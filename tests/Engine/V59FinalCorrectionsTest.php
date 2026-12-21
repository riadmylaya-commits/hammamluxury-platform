<?php

namespace Tests\Engine;

use App\Domain\Catalogue\Presentation;
use App\Domain\Messaging\MessageService;
use App\Mail\BookingMail;
use App\Mail\BookingMessageMail;
use App\Models\Booking;
use App\Models\BookingDecline;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;

/** Derniers ajustements : boutons des e-mails, aucun frais potentiel après annulation gratuite ou frais réglés, montants anglais, langue des espaces. */
class V59FinalCorrectionsTest extends BookingFlowTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'fr']);
        app()->setLocale('fr');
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

    private function mail(Booking $b, string $event, string $audience = 'client', string $locale = 'fr'): string
    {
        return html_entity_decode(strip_tags((new BookingMail($b->fresh(), $event, $audience))->locale($locale)->render()));
    }

    public function test_tracking_button_says_request_until_the_venue_confirms(): void
    {
        $b = $this->request('10:00');
        $this->assertStringContainsString('Suivre ma demande', $this->mail($b, 'created'));
        $this->assertStringContainsString('Track my request', $this->mail($b, 'created', 'client', 'en'));
        $this->assertStringNotContainsString('Suivre ma réservation', $this->mail($b, 'created'));

        $this->bookings->accept($b);
        $this->assertStringContainsString('Suivre ma réservation', $this->mail($b, 'confirmed'));
        $this->assertStringContainsString('Track my booking', $this->mail($b, 'confirmed', 'client', 'en'));
    }

    public function test_declined_email_offers_to_search_another_spa(): void
    {
        $b = $this->request('10:00');
        $this->bookings->decline($b, 'partner', BookingDecline::REASONS[0]);
        $this->assertStringContainsString('Rechercher un autre spa', $this->mail($b, 'declined'));
        $this->assertStringContainsString('Find another spa', $this->mail($b, 'declined', 'client', 'en'));
        $this->assertStringContainsString('/fr/recherche', (new BookingMail($b->fresh(), 'declined', 'client'))->render());
    }

    public function test_venue_emails_link_to_the_login_protected_dashboard_without_any_token(): void
    {
        $b = $this->request('10:00');
        foreach (['created', 'cancelled'] as $event) {
            $html = (new BookingMail($b->fresh(), $event, 'partner'))->render();
            $this->assertStringContainsString($b->partnerUrl(), $html);
            $this->assertStringContainsString('Ouvrir dans mon espace', $html);
            $this->assertStringNotContainsString($b->manage_token, $html);
        }
        $this->assertStringNotContainsString('Ouvrir dans mon espace', (new BookingMail($b->fresh(), 'created', 'client'))->render());
        $this->get($b->partnerUrl())->assertRedirect();
    }

    public function test_free_or_settled_cancellation_shows_no_potential_fee(): void
    {
        $b = $this->request('19:00');
        $this->bookings->accept($b);
        $this->bookings->cancel($b->fresh(), 'client');
        $text = $this->mail($b, 'cancelled');
        $this->assertStringContainsString('Annulation sans frais', $text);
        $this->assertStringNotContainsString('100 %', $text);
        $this->assertStringNotContainsString('Annulation gratuite jusqu', $text);
        $this->assertStringContainsString('Montant dû', $text);

        $late = $this->request('18:00');
        $this->bookings->accept($late);
        CarbonImmutable::setTestNow($late->start_at->subHours(3));
        $this->bookings->cancel($late->fresh(), 'client');
        $late->fresh()->forceFill(['cancel_fee' => 450.50, 'total' => 450.50])->saveQuietly();
        $this->assertStringContainsString('Annulation gratuite jusqu', $this->mail($late, 'cancelled'));

        $this->bookings->setPaymentStatus($late->fresh(), 'partner', 'paid');
        $text = $this->mail($late, 'cancelled');
        $this->assertStringContainsString('déclarés réglés', $text);
        $this->assertStringNotContainsString('Annulation gratuite jusqu', $text);
        $this->assertStringContainsString('Montant dû', $text);
        $this->assertStringNotContainsString('100 %', $text);
        $this->assertStringContainsString("450.50\u{A0}MAD", $this->mail($late, 'cancelled', 'client', 'en'));
    }

    public function test_new_message_emails_leave_no_placeholder_in_french_or_english(): void
    {
        $b = $this->request('19:00');
        foreach (['fr', 'en'] as $locale) {
            $b->forceFill(['locale' => $locale])->saveQuietly();
            foreach (['client' => 'partner', 'partner' => 'client'] as $sender => $audience) {
                $message = app(MessageService::class)->send($b->fresh(), $sender, 'Bonjour '.$locale.$sender, $sender === 'partner' ? $b->spa->decisionUser() : null);
                $html = (new BookingMessageMail($message, $audience))->locale($locale)->render();
                $this->assertDoesNotMatchRegularExpression('/:(name|ref|spa)\b/', $html);
                $this->assertStringContainsString($b->reference, $html);
            }
        }
    }

    public function test_english_amounts_use_a_decimal_point(): void
    {
        app()->setLocale('en');
        $this->assertSame("450.50\u{A0}MAD", Presentation::money(450.5, 'MAD'));
        $this->assertSame("1,250\u{A0}MAD", Presentation::money(1250, 'MAD'));
        app()->setLocale('fr');
        $this->assertSame("450,50\u{A0}MAD", Presentation::money(450.5, 'MAD'));
    }

    public function test_panel_language_follows_the_account_and_can_be_switched(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'locale' => 'fr', 'email_verified_at' => now()]);
        $this->actingAs($admin)->post('/admin/langue/en')->assertRedirect();
        $this->assertSame('en', $admin->fresh()->locale);
        $this->post('/admin/langue/xx')->assertNotFound();
        $this->assertSame('en', $admin->fresh()->locale);
    }
}
