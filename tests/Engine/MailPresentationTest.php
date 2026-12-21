<?php

namespace Tests\Engine;

use App\Domain\Messaging\InlineLogo;
use App\Mail\BookingMail;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Mail;

class MailPresentationTest extends BookingFlowTestCase
{
    public function test_each_piece_of_information_has_its_own_line_and_cancellation_terms_their_own_box_in_three_languages(): void
    {
        $b = $this->submit($this->intent('17:00', ['treatment' => $this->h->id, 'party' => 1]))['booking'];

        foreach (['fr' => ['Horaire', 'Prestations', 'Montant total', 'Conditions d’annulation', 'Heure du Maroc'],
            'en' => ['Time', 'Treatments', 'Total amount', 'Cancellation terms', 'Morocco local time'],
            'es' => ['Horario', 'Servicios', 'Importe total', 'Condiciones de cancelación', 'Hora de Marruecos']] as $locale => $labels) {
            foreach (['created', 'confirmed', 'declined', 'cancelled', 'expired'] as $event) {
                $html = (new BookingMail($b, $event, 'client'))->locale($locale)->render();
                $this->assertSame(7, substr_count($html, 'class="details-label"'), "$locale/$event : sept lignes");
                foreach ($labels as $label) {
                    $this->assertStringContainsString($label, $html, "$locale/$event");
                }
                $this->assertMatchesRegularExpression('/class="panel".*'.preg_quote($labels[3], '/').'/s', $html, "$locale/$event : encadré");
                $this->assertStringContainsString('17:00 → ', $html, 'Horaire de la réservation, heure du Maroc');
                $this->assertStringContainsString('#1f4d3f', $html);
                $this->assertStringContainsString('#c4753b', $html);
            }
        }
    }

    public function test_the_plain_text_version_carries_no_markup(): void
    {
        $this->h->update(['name_fr' => 'Hammam enfant <12 ans']);
        $b = $this->submit($this->intent('17:00', ['treatment' => $this->h->id, 'party' => 1]))['booking'];
        $mail = (new BookingMail($b, 'created', 'client'))->locale('fr');
        $text = (string) app(Markdown::class)->renderText('emails.booking', $mail->buildViewData() + $mail->content()->with);

        $this->assertStringContainsString('Horaire : 17:00', $text);
        $this->assertStringContainsString('Hammam enfant <12 ans', $text);
        $this->assertStringContainsString('Montant total', $text);
        $this->assertStringContainsString('/reservation/', $text);
        $this->assertStringNotContainsString('<td', $text);
        $this->assertStringNotContainsString('<table', $text);
    }

    public function test_the_logo_travels_inside_the_email_instead_of_being_loaded_from_the_site(): void
    {
        $b = $this->submit($this->intent('17:00', ['treatment' => $this->h->id, 'party' => 1]))['booking'];
        config(['mail.default' => 'array']);
        app()->forgetInstance('mail.manager');
        Mail::clearResolvedInstances();

        Mail::to('client@example.test')->sendNow((new BookingMail($b, 'created', 'client'))->locale('fr'));
        $sent = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->last();
        $raw = $sent->toString();
        $html = $sent->getOriginalMessage()->getHtmlBody();

        $this->assertStringContainsString('cid:'.InlineLogo::CID, $html);
        $this->assertStringNotContainsString('logo-hammamluxury.png?v=', $html);
        $this->assertStringContainsString('Content-ID: <'.InlineLogo::CID.'>', $raw);
        $this->assertStringContainsString('Content-Disposition: inline', $raw);
    }
}
