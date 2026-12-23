<?php

namespace Tests\Engine;

use App\Filament\Admin\Resources\BookingResource\Pages\ListBookings;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\User;
use App\Support\PlatformSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Plafond de demandes simultanément en attente par client, demande identique refusée, adresse e-mail d'un tiers sans effet sur son titulaire. */
class PendingRequestLimitTest extends BookingFlowTestCase
{
    private const HOME = '196.12.0.10';

    /** @return array{ok: bool, booking: ?Booking, error: string, reason: string} */
    private function hammam(string $time, string $origin = self::HOME, string $email = 'client@example.test', int $party = 1): array
    {
        return $this->submit($this->intent($time, ['treatment' => $this->h->id, 'party' => $party]), ['email' => $email, 'origin' => $origin] + $this->customer);
    }

    public function test_fourth_pending_request_is_refused_and_a_closed_one_frees_a_place(): void
    {
        foreach (['09:00', '10:00', '11:00'] as $time) {
            $this->assertTrue($this->hammam($time)['ok']);
        }
        $fourth = $this->hammam('12:00');
        $this->assertSame([false, 'pending_limit'], [$fourth['ok'], $fourth['reason']]);
        $this->assertSame(__('booking.pending_limit', ['max' => 3]), $fourth['error']);
        $this->assertSame(3, Booking::count());

        // Confirmée, refusée, annulée, expirée : chacune libère une place du plafond.
        [$a, $b, $c] = Booking::orderBy('id')->get()->all();
        $this->bookings->accept($a, 'partner');
        $this->assertTrue($this->hammam('12:00')['ok']);
        $this->assertFalse($this->hammam('13:00')['ok']);
        $this->bookings->decline($b, 'partner', 'treatment_unavailable');
        $this->assertTrue($this->hammam('13:00')['ok']);
        $this->bookings->cancel($c, 'client');
        $this->assertTrue($this->hammam('16:00')['ok']);
        $this->assertFalse($this->hammam('17:00')['ok']);
        $this->travelTo(now()->addDay());
        $this->bookings->expireWaiting();
        $this->travelBack();
        $this->assertSame(0, Booking::where('status', 'waiting')->count());
        $this->assertTrue($this->hammam('17:00')['ok']);
    }

    public function test_request_past_its_deadline_no_longer_counts_before_the_expiration_task_runs(): void
    {
        foreach (['09:00', '10:00', '11:00'] as $time) {
            $this->assertTrue($this->hammam($time)['ok']);
        }
        Booking::query()->first()->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->assertTrue($this->hammam('12:00')['ok']);
    }

    public function test_identical_request_is_refused_while_the_first_is_pending_or_confirmed(): void
    {
        $first = $this->hammam('10:00');
        $again = $this->hammam('10:00');
        $this->assertSame([false, 'duplicate_request'], [$again['ok'], $again['reason']]);
        $this->assertStringNotContainsString($first['booking']->reference, $again['error'], 'La référence n’est pas divulguée : l’adresse saisie n’est pas vérifiée');
        // Même créneau, autre composition : ce n'est pas la même demande.
        $this->assertTrue($this->hammam('10:00', party: 2)['ok']);

        $this->bookings->accept($first['booking'], 'partner');
        $this->assertSame('duplicate_request', $this->hammam('10:00')['reason']);
        $this->bookings->cancel($first['booking']->fresh(), 'client');
        $this->assertTrue($this->hammam('10:00')['ok']);
        // Formulaire renvoyé deux fois : la même demande est rendue, sans doublon ni refus.
        $prepared = $this->intent('16:00', ['treatment' => $this->h->id, 'party' => 1]);
        $customer = ['origin' => self::HOME] + $this->customer;
        $this->assertSame($this->submit($prepared, $customer)['booking']->id, $this->submit($prepared, $customer)['booking']->id);
    }

    public function test_someone_else_typing_the_address_cannot_block_its_owner(): void
    {
        // Un tiers saisit l'adresse du client depuis une autre connexion jusqu'à son propre plafond.
        foreach (['09:00', '10:00', '11:00'] as $time) {
            $this->assertTrue($this->hammam($time, '41.250.9.9')['ok']);
        }
        $this->assertSame('pending_limit', $this->hammam('12:00', '41.250.9.9')['reason']);

        // Le titulaire garde ses trois demandes, y compris sur un créneau déjà demandé par le tiers.
        foreach (['10:00', '12:00', '13:00'] as $time) {
            $this->assertTrue($this->hammam($time)['ok']);
        }
        $this->assertSame('pending_limit', $this->hammam('16:00')['reason']);
        // L'empreinte enregistrée ne contient pas l'adresse de connexion.
        $this->assertSame(0, Booking::where('origin_hash', 'like', '%196.12%')->orWhereNull('origin_hash')->count());
    }

    public function test_other_customers_and_partner_entries_are_not_limited(): void
    {
        foreach (['09:00', '10:00', '11:00'] as $time) {
            $this->assertTrue($this->hammam($time)['ok']);
        }
        $this->assertTrue($this->hammam('12:00', email: 'autre@example.test')['ok']);
        // Adresse qui ne diffère que par un accent : c'est un autre client, même si la base les compare comme égales.
        $this->assertTrue($this->hammam('12:00', email: 'cliént@example.test')['ok']);
        // Saisie de l'établissement avec la même adresse : confirmée d'emblée, hors plafond.
        $offline = $this->bookings->bookOffline($this->spa, $this->at('13:00'), [['treatment' => $this->h->slug, 'party' => 1]], $this->customer, 'phone');
        $this->assertSame('confirmed', $offline->status);
    }

    public function test_only_an_administrator_changes_the_limit_and_the_change_is_logged(): void
    {
        $this->assertSame(3, PlatformSettings::maxPendingRequests());
        try {
            PlatformSettings::setMaxPendingRequests(1);
            $this->fail('Un visiteur ne règle pas le plafond');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListBookings::class)->callAction('pendingLimit', ['max' => 0])->assertHasActionErrors(['max']);
        Livewire::test(ListBookings::class)->callAction('pendingLimit', ['max' => 1])->assertHasNoActionErrors();
        $this->assertSame(1, PlatformSettings::maxPendingRequests());
        $this->assertSame(['old' => 3, 'new' => 1], collect(ActivityLog::where('action', 'platform.setting_changed')->sole()->properties)->only(['old', 'new'])->all());
        auth()->logout();

        $this->assertTrue($this->hammam('09:00')['ok']);
        $second = $this->hammam('10:00');
        $this->assertSame(__('booking.pending_limit', ['max' => 1]), $second['error']);
    }

    public function test_message_exists_in_the_three_public_languages(): void
    {
        foreach (['fr' => 'demandes en attente', 'en' => 'requests awaiting', 'es' => 'solicitudes pendientes'] as $locale => $needle) {
            $this->assertStringContainsString($needle, __('booking.pending_limit', ['max' => 3], $locale));
            $this->assertNotSame('booking.duplicate_request', __('booking.duplicate_request', [], $locale));
        }
    }
}
