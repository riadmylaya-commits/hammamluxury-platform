<?php

namespace Tests\Engine;

use App\Mail\BookingMail;
use App\Mail\BookingMessageMail;
use App\Models\Booking;
use App\Models\BookingDecline;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;

/** Coordonnées décidées côté serveur, conditions figées, vocabulaire demande / réservation, mention « heure du Maroc ». */
class RequestBookingWordingAndContactTest extends BookingFlowTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'fr']);
        app()->setLocale('fr');
        $this->spa->update(['phone' => '+212524000111', 'address' => '7 derb du Test, Médina']);
    }

    private function request(string $time): Booking
    {
        return $this->submit($this->intent($time, ['treatment' => $this->m->id, 'party' => 1]))['booking'];
    }

    /** @return array{0: bool, 1: bool} coordonnées présentes dans la page de suivi, dans l'API */
    private function exposure(Booking $b): array
    {
        $html = $this->get('/fr/reservation/'.$b->manage_token)->assertOk()->getContent();
        $api = $this->getJson('/api/v1/bookings/'.$b->manage_token)->assertOk()->json('data.spa');

        return [str_contains($html, '+212524000111') || str_contains($html, '7 derb du Test'), isset($api['phone']) || isset($api['address'])];
    }

    public function test_venue_contact_is_decided_server_side_for_every_state(): void
    {
        $pending = $this->request('10:00');
        $this->assertSame([false, false], $this->exposure($pending), 'Demande en attente : masquées');
        $this->assertNull($pending->venueContact());

        $this->bookings->accept($pending);
        $this->assertSame([true, true], $this->exposure($pending->fresh()), 'Réservation confirmée : affichées');

        $this->bookings->cancel($pending->fresh(), 'client');
        $this->assertSame([false, false], $this->exposure($pending->fresh()), 'Réservation annulée sans frais : masquées');

        $declined = $this->request('11:30');
        $this->bookings->decline($declined, 'partner', BookingDecline::REASONS[0]);
        $this->assertSame([false, false], $this->exposure($declined->fresh()), 'Demande refusée : masquées');

        $withdrawn = $this->request('13:00');
        $this->bookings->cancel($withdrawn, 'client');
        $this->assertSame([false, false], $this->exposure($withdrawn->fresh()), 'Demande annulée avant confirmation : masquées');

        $expired = $this->request('17:30');
        $expired->update(['expires_at' => now()->subMinute()]);
        $this->artisan('hl:expire-waiting');
        $this->assertSame('expired', $expired->fresh()->status);
        $this->assertSame([false, false], $this->exposure($expired->fresh()), 'Demande expirée : masquées');

        $late = $this->request('19:00');
        $this->bookings->accept($late);
        CarbonImmutable::setTestNow($late->start_at->subHours(3));
        $this->bookings->cancel($late->fresh(), 'client');
        $this->assertSame([true, true], $this->exposure($late->fresh()), 'Réservation annulée, frais dus : maintenues');

        $this->bookings->setPaymentStatus($late->fresh(), 'partner', 'paid');
        $this->assertSame([false, false], $this->exposure($late->fresh()), 'Frais déclarés réglés : masquées');
        $this->get('/fr/reservation/'.$late->manage_token)->assertSee('Frais d’annulation déclarés réglés par l’établissement');
        $this->get('/en/reservation/'.$late->manage_token)->assertSee('Cancellation fee reported as paid by the venue');
    }

    public function test_accepted_conditions_stay_attached_when_the_venue_changes_them(): void
    {
        $this->spa->update(['cancellation_hours' => null]);
        $this->reload();
        $toConfirm = $this->request('10:00');
        $this->spa->update(['cancellation_hours' => 24]);
        $this->reload();
        $with24 = $this->request('11:30');
        $this->spa->update(['cancellation_hours' => 72]);
        $this->m->update(['cancellation_hours' => 168]);

        $this->assertNull($toConfirm->fresh()->cancellationHours(), 'Conditions « à confirmer » figées : le nouveau délai ne s’applique pas');
        $this->assertTrue($toConfirm->fresh()->cancellationToConfirm());
        $this->assertSame(24, $with24->fresh()->cancellationHours(), 'Délai de 24 h figé malgré le passage à 72 h puis 7 jours');
        $this->assertSame(24, $with24->events()->where('type', 'created')->first()->payload['conditions']['cancellation_hours']);

        $this->bookings->accept($toConfirm);
        CarbonImmutable::setTestNow($toConfirm->start_at->subHour());
        $this->assertSame(0.0, $toConfirm->fresh()->cancelFeeNow(), 'Aucuns frais : les conditions acceptées n’en prévoyaient pas');
    }

    public function test_wording_distinguishes_request_and_booking_in_both_languages(): void
    {
        $b = $this->request('10:00');
        $this->assertSame('Demande en attente de confirmation', $b->statusLabel());
        $this->assertSame('Demande créée', $b->events()->where('type', 'created')->first()->label());
        $this->get('/fr/reservation/'.$b->manage_token)
            ->assertSee('Aucun frais tant que votre demande n’est pas confirmée par l’établissement : jusque-là, vous pouvez l’annuler librement.')
            ->assertSee('au sujet de cette demande')->assertDontSee('au sujet de cette réservation')
            ->assertSee('heure du Maroc')->assertSee('Heure du Maroc')
            ->assertSee('class="navmenu"', false)->assertDontSee('class="pro"', false);
        $this->get('/en/reservation/'.$b->manage_token)->assertSee('Morocco local time')->assertSee('about this request')
            ->assertSee('No fee as long as your request has not been confirmed by the venue: until then, you can cancel it freely.');
        $this->get('/fr')->assertSee('class="pro"', false)->assertDontSee('class="navmenu"', false);

        $msg = $b->messages()->create(['spa_id' => $b->spa_id, 'sender' => 'client', 'body' => 'Bonjour']);
        $this->assertStringContainsString('demande '.$b->reference, (new BookingMessageMail($msg, 'partner'))->envelope()->subject);
        $this->assertStringContainsString('au sujet de votre demande', (new BookingMessageMail($msg, 'client'))->render());

        $this->bookings->cancel($b, 'client');
        $b->refresh();
        $this->assertSame('Demande annulée', $b->statusLabel());
        $this->assertSame('Demande annulée', $b->events()->where('type', 'cancelled')->first()->label());
        $mail = (new BookingMail($b, 'cancelled', 'client'))->render();
        $this->assertStringContainsString('Annulation sans frais', $mail);
        $this->assertStringContainsString('Heure du Maroc', $mail);

        $c = $this->request('11:30');
        $this->bookings->accept($c);
        $c->refresh();
        $this->assertSame('Réservation confirmée', $c->statusLabel());
        $this->assertStringContainsString('réservation '.$c->reference, (new BookingMessageMail($c->messages()->create(['spa_id' => $c->spa_id, 'sender' => 'partner', 'body' => 'Bonjour']), 'client'))->envelope()->subject);
        CarbonImmutable::setTestNow($c->start_at->subHours(3));
        $this->bookings->cancel($c->fresh(), 'client');
        $c->refresh();
        $this->assertSame('Réservation annulée', $c->statusLabel());
        $this->assertSame('Réservation annulée', $c->events()->where('type', 'cancelled')->first()->label());
        $this->assertSame('Annulation tardive : frais dus à l’établissement', $c->events()->where('type', 'cancel:late_fee')->first()->label());
        $this->assertStringContainsString('Frais d’annulation dus directement à l’établissement', (new BookingMail($c, 'cancelled', 'client'))->render());
        $c->update(['cancel_fee' => 450.50]);
        $this->assertStringContainsString("450,50\u{A0}MAD", (new BookingMail($c, 'cancelled', 'client'))->render());
        $c->update(['payment_status' => 'refunded']);
        $refunded = (new BookingMail($c, 'cancelled', 'client'))->render();
        $this->assertStringNotContainsString('Frais d’annulation dus', $refunded);
        $this->assertStringContainsString('aucun montant à régler', $refunded);
        $this->get('/fr/reservation/'.$c->manage_token)->assertOk()->assertDontSee('Frais d’annulation dus');
        $c->update(['payment_status' => 'on_site']);
        app()->setLocale('en');
        $this->assertSame('Booking cancelled', $c->statusLabel());
        $this->assertStringContainsString('Morocco local time', (new BookingMail($c, 'cancelled', 'client'))->render());
    }
}
