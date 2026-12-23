<?php

namespace Tests\Engine;

use App\Domain\Booking\BookingException;
use App\Events\BookingCreated;
use App\Filament\Admin\Resources\BookingResource\Pages\ListBookings;
use App\Models\Allocation;
use App\Models\Booking;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Support\TestMode;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Créneau complet sur une fiche réelle (2 cabines de massage) : aucune double réservation ; seul le mode essai d'un administrateur marque une réservation « essai ». */
class TestModeFullSlotTest extends BookingFlowTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['hl.launch_commission_free' => false]);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]);
    }

    /** @return array{ok: bool, booking: ?Booking, error: string, reason: string} */
    private function massage(string $time, string $email = 'client@example.test'): array
    {
        try {
            return $this->submit($this->intent($time, ['treatment' => $this->m->id, 'party' => 1]), ['email' => $email] + $this->customer);
        } catch (BookingException $e) {
            // Créneau déjà complet : refusé dès l'ouverture du formulaire.
            return ['ok' => false, 'booking' => null, 'error' => $e->getMessage(), 'reason' => $e->reason];
        }
    }

    /** Réservations réelles qui retiennent une cabine sur le créneau. */
    private function held(string $time): int
    {
        return Booking::real()->where('spa_id', $this->spa->id)->where('start_at', $this->at($time))->whereIn('status', ['waiting', 'confirmed'])->count();
    }

    public function test_full_slot_refuses_every_further_request_and_never_double_books(): void
    {
        $this->assertFalse((bool) $this->spa->is_demo);
        $this->assertTrue($this->massage('10:00')['ok']);
        $this->assertTrue($this->massage('10:00', 'second@example.test')['ok']);

        $third = $this->massage('10:00', 'third@example.test');
        $this->assertSame([false, 'unavailable'], [$third['ok'], $third['reason']]);
        // Créneau qui chevauche le créneau complet : refusé lui aussi.
        $this->assertFalse($this->massage('10:30', 'overlap@example.test')['ok']);
        $this->assertSame(2, $this->held('10:00'));
        $this->assertSame(0, Booking::whereIn('email', ['third@example.test', 'overlap@example.test'])->count());

        // Trois formulaires ouverts en même temps sur un créneau libre : deux aboutissent, le troisième est refusé à l'envoi.
        $open = array_map(fn () => $this->intent('11:30', ['treatment' => $this->m->id, 'party' => 1]), [1, 2, 3]);
        $results = array_map(fn (array $i, int $n) => $this->submit($i, ['email' => "form$n@example.test"] + $this->customer), $open, [1, 2, 3]);
        $this->assertSame([true, true, false], array_column($results, 'ok'));
        $this->assertSame(2, $this->held('11:30'));

        // Jamais deux réservations réelles actives sur la même cabine au même moment.
        $perCabin = Allocation::query()->join('bookings', 'bookings.id', '=', 'allocations.booking_id')
            ->where('bookings.is_test', false)->where('allocations.status', 'active')
            ->selectRaw('allocations.resource_id, allocations.start_at, count(*) as n')->groupBy('allocations.resource_id', 'allocations.start_at')->pluck('n');
        $this->assertSame(1, $perCabin->max());

        // Une annulation libère une place, et une seule.
        $this->bookings->cancel($results[0]['booking'], 'client');
        $this->assertTrue($this->massage('11:30', 'after@example.test')['ok']);
        $this->assertFalse($this->massage('11:30', 'toomany@example.test')['ok']);
    }

    public function test_only_an_administrator_in_test_mode_marks_a_real_listing_booking_as_test(): void
    {
        $seen = [];
        Event::listen(BookingCreated::class, function (BookingCreated $e) use (&$seen): void {
            $seen[$e->booking->email] = (bool) $e->booking->is_test;
        });
        $this->massage('10:00');
        $this->massage('10:00', 'second@example.test');

        // Ni l'adresse de l'administrateur saisie par un visiteur, ni un partenaire dont la session porterait la marque n'ouvrent le mode essai.
        $this->assertFalse($this->massage('10:00', $this->admin->email)['ok']);
        $partner = User::create(['name' => 'Partenaire', 'email' => 'partner@example.test', 'password' => 'secret-test', 'role' => 'partner', 'email_verified_at' => now()]);
        $this->actingAs($partner);
        session(['hl.test_mode' => true]);
        $this->assertFalse(TestMode::active());
        $this->assertFalse($this->massage('10:00', 'partner-try@example.test')['ok']);
        try {
            TestMode::set(true);
            $this->fail('Un partenaire a ouvert le mode essai.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        session()->forget('hl.test_mode');

        // Administrateur connecté sans mode essai : règles normales.
        $this->actingAs($this->admin);
        $this->assertFalse($this->massage('10:00', 'admin-normal@example.test')['ok']);

        // Mode essai ouvert : le créneau complet reste refusé ; sur un créneau libre, la réservation est marquée dès sa création,
        // avant la notification, sans commission, et ne retient aucune place.
        TestMode::set(true);
        $this->assertFalse($this->massage('10:00', 'essai-complet@example.test')['ok']);
        $test = $this->massage('11:30', 'essai@example.test');
        $this->assertTrue($test['ok'], $test['error']);
        $this->assertTrue($test['booking']->is_test);
        $this->assertTrue($seen['essai@example.test']);
        $this->bookings->accept($test['booking'], 'partner');
        $this->travelTo($test['booking']->end_at->addHours(5)->toMutable());
        $this->bookings->complete($test['booking'], 'admin');
        $this->travelBack();
        $this->assertSame(0, LedgerEntry::where('booking_id', $test['booking']->id)->count());
        $this->assertSame(0.0, $test['booking']->fresh()->commissionDue());
        $this->assertSame(0, $this->held('11:30'));

        // Mode essai ouvert : une réservation saisie pour l'établissement (téléphone, sur place) reste réelle et retient sa cabine.
        $offline = $this->bookings->bookOffline($this->spa, $this->at('11:30'), [['treatment' => $this->m->id, 'party' => 1]], $this->customer, 'phone', $this->admin->id);
        $this->assertFalse($offline->fresh()->is_test);
        $this->assertSame(1, $this->held('11:30'));

        // Mode essai fermé, puis déconnexion : les réservations redeviennent réelles et le créneau se remplit normalement.
        TestMode::set(false);
        $real = $this->massage('11:30', 'admin-after@example.test');
        $this->assertFalse($real['booking']->fresh()->is_test);
        TestMode::set(true);
        auth()->logout();
        $this->assertFalse(TestMode::active());
        $this->assertFalse($this->massage('11:30', 'visitor@example.test')['ok']);
        $this->assertSame(2, $this->held('11:30'));
        $this->assertSame(['essai@example.test'], array_keys(array_filter($seen)));
    }

    public function test_the_administrator_opens_and_closes_test_mode_from_the_bookings_page(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);
        Livewire::test(ListBookings::class)->assertActionVisible('testModeOn')->assertActionHidden('testModeOff')->callAction('testModeOn');
        $this->assertTrue(session('hl.test_mode'));
        Livewire::test(ListBookings::class)->assertActionVisible('testModeOff')->callAction('testModeOff');
        $this->assertNull(session('hl.test_mode'));
    }
}
