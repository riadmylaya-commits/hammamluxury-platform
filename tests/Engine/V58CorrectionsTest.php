<?php

namespace Tests\Engine;

use App\Domain\Billing\BillingNotifier;
use App\Domain\Billing\BillingSettings;
use App\Domain\Catalogue\Presentation;
use App\Filament\Admin\Resources\BookingResource as AdminBookings;
use App\Filament\Partner\Resources\BookingResource as PartnerBookings;
use App\Filament\Partner\Resources\BookingResource\Pages\ViewBooking;
use App\Jobs\SendBillingNotification;
use App\Jobs\SendBookingNotification;
use App\Mail\BookingMail;
use App\Models\BillingNotification;
use App\Models\BillingSetting;
use App\Models\Booking;
use App\Models\BookingDecline;
use App\Models\BookingNotification;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

/** Lot de corrections : libellés demande / réservation, e-mails (frais, lien de suivi, décimales), facturation désactivée muette. */
class V58CorrectionsTest extends BookingFlowTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'fr']);
        app()->setLocale('fr');
        $this->spa->update(['phone' => '+212524000111', 'address' => '7 derb du Test, Médina']);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function request(string $time): Booking
    {
        return $this->submit($this->intent($time, ['treatment' => $this->m->id, 'party' => 1]))['booking'];
    }

    private function mail(Booking $b, string $event): string
    {
        return html_entity_decode(strip_tags((new BookingMail($b->fresh(), $event, 'client'))->render()));
    }

    private function billing(bool $on): void
    {
        BillingSetting::updateOrCreate(['key' => 'enabled'], ['value' => $on ? '1' : '0']);
        $this->app->forgetInstance(BillingSettings::class);
    }

    public function test_titles_keep_the_validated_capitalisation_and_no_technical_label_remains(): void
    {
        $this->assertSame('Demandes et réservations', PartnerBookings::getTitleCasePluralModelLabel());
        $this->assertSame('Demandes et réservations', AdminBookings::getTitleCasePluralModelLabel());
        foreach (['fr', 'en'] as $locale) {
            foreach (['venue', 'request', 'cancel_request', 'customer_total_request', 'requested_formula', 'free_while_pending', 'free_deadline_passed', 'cancellation'] as $key) {
                $this->assertNotSame("partner.$key", __("partner.$key", [], $locale), "$locale : partner.$key");
            }
        }
    }

    public function test_a_request_is_a_request_until_the_venue_confirms(): void
    {
        $b = $this->request('10:00');
        $this->assertTrue($b->isRequest());
        $this->bookings->accept($b);
        $this->assertFalse($b->fresh()->isRequest());
        $this->bookings->cancel($b->fresh(), 'client');
        $this->assertFalse($b->fresh()->isRequest(), 'une réservation annulée reste une réservation');
    }

    public function test_declined_and_expired_emails_state_that_nothing_is_due_without_conditions(): void
    {
        $declined = $this->request('10:00');
        $this->bookings->decline($declined, 'partner', BookingDecline::REASONS[0]);
        $expired = $this->request('11:30');
        $expired->update(['expires_at' => now()->subMinute()]);
        $this->artisan('hl:expire-waiting');

        foreach ([[$declined, 'declined'], [$expired, 'expired']] as [$b, $event]) {
            $text = $this->mail($b, $event);
            $this->assertStringContainsString('Aucun frais n’est dû pour cette demande.', $text);
            $this->assertStringNotContainsString('100 %', $text, $event);
            $this->assertStringNotContainsString('Annulation gratuite jusqu', $text, $event);
            $b->update(['locale' => 'en']);
            app()->setLocale('en');
            $this->assertStringContainsString('No fee is due for this request.', $this->mail($b, $event));
            app()->setLocale('fr');
        }
    }

    public function test_cancelled_request_email_is_free_and_shows_no_conditions(): void
    {
        $b = $this->request('10:00');
        $this->bookings->cancel($b, 'client');
        $text = $this->mail($b, 'cancelled');
        $this->assertStringContainsString('Annulation sans frais', $text);
        $this->assertStringNotContainsString('100 %', $text);
        $this->assertStringNotContainsString($b->manage_token, (new BookingMail($b->fresh(), 'cancelled', 'client'))->render());
    }

    public function test_fee_due_email_links_to_the_tracking_page_with_decimals_then_stops_claiming(): void
    {
        $b = $this->request('19:00');
        $this->bookings->accept($b);
        CarbonImmutable::setTestNow($b->start_at->subHours(3));
        $this->bookings->cancel($b->fresh(), 'client');
        $b->fresh()->forceFill(['cancel_fee' => 450.50, 'total' => 450.50])->saveQuietly();

        $html = (new BookingMail($b->fresh(), 'cancelled', 'client'))->render();
        $this->assertStringContainsString('/fr/reservation/'.$b->manage_token, $html);
        $text = $this->mail($b, 'cancelled');
        $this->assertStringContainsString("450,50\u{A0}MAD", $text);
        $this->assertStringNotContainsString('451', $text);
        $this->assertStringContainsString('Les coordonnées de l’établissement figurent sur votre page de suivi.', $text);
        $this->assertStringNotContainsString($b->manage_token, (new BookingMail($b->fresh(), 'cancelled', 'partner'))->render());

        $this->bookings->setPaymentStatus($b->fresh(), 'partner', 'paid');
        $text = $this->mail($b, 'cancelled');
        $this->assertStringContainsString('Frais d’annulation déclarés réglés par l’établissement', $text);
        $this->assertStringNotContainsString($b->manage_token, (new BookingMail($b->fresh(), 'cancelled', 'client'))->render());
    }

    public function test_money_keeps_cents_and_never_wraps(): void
    {
        $this->assertSame("450,50\u{A0}MAD", Presentation::money(450.5, 'MAD'));
        $this->assertSame("0\u{A0}MAD", Presentation::money(0, 'MAD'));
        $this->assertSame("1\u{A0}250\u{A0}MAD", Presentation::money('1250.00', 'MAD'));
    }

    public function test_disabled_billing_sends_no_financial_notification_and_keeps_history(): void
    {
        Queue::fake();
        Mail::fake();
        config(['hl.alert_email' => 'alerte@example.test']);
        $this->billing(false);
        $row = fn (string $key, array $extra) => BillingNotification::create([
            'dedupe_key' => $key, 'notifiable_type' => $this->spa->partner->getMorphClass(), 'notifiable_id' => $this->spa->partner->id,
            'event' => 'statement_available', 'audience' => 'partner', 'recipient' => 'fictif@example.test',
        ])->forceFill($extra)->saveQuietly();
        $row('a', ['status' => 'failed', 'attempts' => 1]);
        $row('b', ['status' => 'queued', 'queued_at' => now()->subDay()]);
        $row('c', ['status' => 'failed', 'attempts' => 6]);
        $before = BillingNotification::orderBy('id')->get(['status', 'attempts', 'alerted_at'])->toArray();

        $this->assertSame(0, app(BillingNotifier::class)->retry());
        $this->artisan('hl:notifications-retry --alert')->assertSuccessful();
        $this->artisan('hl:commission-alerts')->assertSuccessful();
        foreach (BillingNotification::pluck('id') as $id) {
            (new SendBillingNotification($id))->handle();
        }
        app(BillingNotifier::class)->dispatch($this->spa->partner, 'statement_available', 'partner', 'fictif@example.test', [], 'd');

        Queue::assertNothingPushed();
        Mail::assertNothingSent();
        $this->assertSame($before, BillingNotification::orderBy('id')->take(3)->get(['status', 'attempts', 'alerted_at'])->toArray(), 'historique inchangé');
        $this->assertSame('planned', BillingNotification::where('dedupe_key', 'like', '%:d')->value('status'));

        $this->billing(true);
        $this->assertSame(2, app(BillingNotifier::class)->retry(), 'échouée et restée en file ; l’échec définitif et la ligne récente ne sont pas relancés');
    }

    public function test_monitor_state_reports_overdue_requests_unsent_notifications_and_billing(): void
    {
        $this->billing(false);
        $b = $this->request('10:00');
        $state = function (): array {
            Artisan::call('hl:monitor-state');
            parse_str(str_replace("\n", '&', trim(Artisan::output())), $out);

            return $out;
        };
        $this->assertSame('0', $state()['waiting_overdue']);
        $this->assertSame('0', $state()['billing_enabled']);

        $b->update(['expires_at' => now()->subMinutes(6)]);
        BookingNotification::where('booking_id', $b->id)->take(1)->get()->each->update(['status' => 'failed', 'attempts' => 6]);
        $this->billing(true);
        $s = $state();
        $this->assertSame('1', $s['waiting_overdue']);
        $this->assertSame('1', $s['notifications_unsent']);
        $this->assertSame('1', $s['billing_enabled']);
        $this->assertSame('0', $s['commission_on_fees']);
    }

    public function test_monitor_state_separates_mail_held_by_the_quota_from_stuck_and_failed_mail(): void
    {
        $this->billing(false);
        $state = function (): array {
            Artisan::call('hl:monitor-state');
            parse_str(str_replace("\n", '&', trim(Artisan::output())), $out);

            return array_intersect_key($out, array_flip(['notifications_stuck', 'notifications_failed', 'notifications_held', 'notifications_unsent']));
        };
        $all = BookingNotification::where('booking_id', $this->request('10:00')->id)->orderBy('id')->get();
        $this->assertGreaterThanOrEqual(2, $all->count());
        BookingNotification::query()->update(['status' => 'sent', 'error' => null]);
        $none = ['notifications_stuck' => '0', 'notifications_failed' => '0', 'notifications_held' => '0', 'notifications_unsent' => '0'];
        $this->assertSame($none, $state());

        // Retenu par le plafond depuis une heure : ni bloqué ni en échec.
        $all[0]->forceFill(['status' => 'planned', 'error' => SendBookingNotification::DEFERRED, 'created_at' => now()->subHour()])->save();
        $this->assertEquals(['notifications_held' => '1'] + $none, $state());
        $this->assertSame('0', $state()['notifications_unsent']);

        // Un échec survenu pendant qu'un e-mail est retenu est compté à part.
        $all[1]->forceFill(['status' => 'failed', 'error' => '550 No Such User Here', 'alerted_at' => null])->save();
        $s = $state();
        $this->assertSame(['0', '1', '1', '1'], [$s['notifications_stuck'], $s['notifications_failed'], $s['notifications_held'], $s['notifications_unsent']]);

        // Resté en file sans motif (ou avec un autre motif) : bloqué.
        $all[1]->forceFill(['status' => 'queued', 'error' => null, 'created_at' => now()->subMinutes(20)])->save();
        $s = $state();
        $this->assertSame(['1', '0', '1'], [$s['notifications_stuck'], $s['notifications_failed'], $s['notifications_held']]);
        $all[1]->forceFill(['status' => 'planned', 'error' => 'Connexion refusée'])->save();
        $this->assertSame('1', $state()['notifications_stuck']);

        // Retenu par le plafond après le nombre maximal de tentatives : la reprise ne le relance plus, il est bloqué et non retenu.
        $all[0]->forceFill(['attempts' => BookingNotification::MAX_ATTEMPTS])->save();
        $s = $state();
        $this->assertSame(['2', '0'], [$s['notifications_stuck'], $s['notifications_held']]);
    }

    public function test_partner_sheet_words_a_request_and_never_shows_a_stale_free_cancellation_date(): void
    {
        $this->actingAs($this->spa->partner->user);
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa, true);
        $sheet = fn (Booking $b) => Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()]);

        $b = $this->request('19:00');
        $sheet($b)->assertSee('Prix de la demande')->assertSee('Formule demandée')->assertSee('Sans frais tant que la demande n’est pas confirmée')
            ->assertDontSee('Prix de la réservation')->assertDontSee('Formule réservée')->assertDontSee('partner.venue')->assertDontSee('Annulation gratuite jusqu’au');

        $this->bookings->accept($b);
        $sheet($b)->assertSee('Prix de la réservation')->assertSee('Formule réservée')->assertSee('Annulation gratuite jusqu’au')->assertSee(__('ui.morocco_time'));

        CarbonImmutable::setTestNow($b->start_at->subHours(3));
        $sheet($b)->assertDontSee('Annulation gratuite jusqu’au')->assertSee('dépassé : 100 % dû à l’établissement');

        CarbonImmutable::setTestNow($b->start_at->addMinutes(5));
        $sheet($b)->assertDontSee('Annulation gratuite jusqu’au')->assertDontSee('dépassé : 100 % dû');
    }

    public function test_confirmed_booking_exposes_the_full_venue_contact_and_a_withdrawn_request_shows_no_conditions_heading(): void
    {
        $this->spa->update(['address' => '7 derb du Test', 'phone' => '+212524000111', 'whatsapp' => '+212661000222', 'email' => 'accueil@spa-fictif.example.test', 'lat' => 31.6295, 'lng' => -7.9811]);

        // Avant confirmation : zone approximative seule, ni position exacte, ni lien Google Maps, ni itinéraire.
        $page = $this->get('/fr/spa/'.$this->spa->slug)->assertOk()->assertSee('Zone approximative')
            ->assertDontSee('31.6295')->assertDontSee('-7.9811')->assertDontSee('google.com/maps')->assertDontSee('Itinéraire Google Maps')->assertDontSee('7 derb du Test');
        $card = $this->getJson('/api/v1/spas/'.$this->spa->slug)->json();
        $this->assertStringNotContainsString('31.6295', json_encode($card));
        $this->assertStringNotContainsString('google.com/maps', json_encode($card));
        $zone = $this->spa->fresh()->approximateZone();
        $this->assertNotSame([31.6295, -7.9811], [$zone['lat'], $zone['lng']]);
        $this->assertLessThan(0.0021, abs($zone['lat'] - 31.6295));
        $this->assertLessThan(0.0021, abs($zone['lng'] + 7.9811));

        $b = $this->request('19:00');
        $this->get('/fr/reservation/'.$b->manage_token)->assertDontSee('accueil@spa-fictif.example.test')->assertDontSee('google.com/maps');
        $this->assertArrayNotHasKey('email', $this->getJson('/api/v1/bookings/'.$b->manage_token)->json('data.spa'));

        $this->bookings->accept($b);
        $this->get('/fr/reservation/'.$b->manage_token)->assertSee('7 derb du Test')->assertSee('tel:+212524000111', false)
            ->assertSee('wa.me/212661000222', false)->assertSee('mailto:accueil@spa-fictif.example.test', false)
            ->assertSee('google.com/maps', false)->assertSee('Itinéraire Google Maps');
        $api = $this->getJson('/api/v1/bookings/'.$b->manage_token)->json('data.spa');
        $this->assertSame('accueil@spa-fictif.example.test', $api['email']);
        $this->assertStringContainsString('google.com/maps', $api['maps_url']);

        $this->spa->update(['phone' => null, 'google_place_id' => null, 'lat' => null, 'lng' => null, 'google_maps_url' => 'https://exemple-malveillant.test/maps']);
        $this->get('/fr/reservation/'.$b->manage_token)->assertSee('wa.me/212661000222', false)->assertDontSee('exemple-malveillant.test')->assertDontSee('tel:', false);
        $this->assertNull($b->fresh()->venueContact()['maps_url']);
        $this->spa->update(['google_maps_url' => 'https://maps.app.goo.gl/abc123']);
        $this->assertSame('https://maps.app.goo.gl/abc123', $b->fresh()->venueContact()['maps_url']);
        $this->spa->update(['phone' => '+212524000111']);

        $withdrawn = $this->request('17:00');
        $this->bookings->cancel($withdrawn, 'client');
        $this->get('/fr/reservation/'.$withdrawn->manage_token)->assertDontSee('Conditions d’annulation')->assertDontSee('accueil@spa-fictif.example.test');
        $this->get('/en/reservation/'.$withdrawn->manage_token)->assertDontSee('Cancellation conditions')->assertDontSee('Cancellation policy');
    }
}
