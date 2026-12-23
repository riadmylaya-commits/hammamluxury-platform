<?php

namespace Tests\Engine;

use App\Domain\Catalogue\Presentation;
use App\Domain\Messaging\InlineLogo;
use App\Livewire\Site\BookingShow;
use App\Mail\BookingMail;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

class MailPresentationTest extends BookingFlowTestCase
{
    public function test_each_piece_of_information_has_its_own_line_and_cancellation_terms_their_own_box_in_three_languages(): void
    {
        $b = $this->submit($this->intent('17:00', ['treatment' => $this->h->id, 'party' => 1]))['booking'];

        foreach (['fr' => ['Horaire', 'Prestations', 'Montant', 'Conditions d’annulation', 'Heure du Maroc'],
            'en' => ['Time', 'Treatments', 'mount', 'Cancellation terms', 'Morocco local time'],
            'es' => ['Horario', 'Servicios', 'Importe', 'Condiciones de cancelación', 'Hora de Marruecos']] as $locale => $labels) {
            foreach (['created', 'confirmed', 'declined', 'cancelled', 'expired'] as $event) {
                $html = (new BookingMail($b, $event, 'client'))->locale($locale)->render();
                $this->assertSame($event === 'created' ? 7 : 8, substr_count($html, 'class="details-label"'), "$locale/$event : une ligne par information");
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

    public function test_treatment_names_follow_the_language_of_the_reader_in_emails_and_on_the_tracking_page(): void
    {
        $this->h->forceFill(['name_fr' => 'Hammam et massage', 'name_en' => 'Hammam and massage', 'name_es' => 'Hammam y masaje'])->saveQuietly();
        app()->setLocale('es');
        $b = $this->submit($this->intent('17:00', ['treatment' => $this->h->id, 'party' => 1]))['booking'];
        app()->setLocale('fr');
        $this->assertSame('es', $b->locale);

        foreach (['fr' => 'Hammam et massage', 'en' => 'Hammam and massage', 'es' => 'Hammam y masaje'] as $locale => $name) {
            foreach (['client', 'partner'] as $audience) {
                $this->assertStringContainsString('1 × '.$name, html_entity_decode((new BookingMail($b->fresh(), 'created', $audience))->locale($locale)->render()), "$locale/$audience");
            }
            app()->setLocale($locale);
            Livewire::test(BookingShow::class, ['token' => $b->manage_token])->assertSee($name);
        }
        app()->setLocale('fr');

        // La prestation réservée est figée : un renommage ultérieur ne change ni l'e-mail ni la page de suivi, dans aucune langue.
        $this->h->forceFill(['name_fr' => 'Gommage royal', 'name_en' => 'Royal scrub', 'name_es' => 'Otro nombre'])->saveQuietly();
        foreach (['fr' => 'Hammam et massage', 'en' => 'Hammam and massage', 'es' => 'Hammam y masaje'] as $locale => $name) {
            $this->assertSame($name, $b->fresh()->localizedLines($locale)[0]['treatment_name']);
            $html = html_entity_decode((new BookingMail($b->fresh(), 'confirmed', 'client'))->locale($locale)->render());
            $this->assertStringContainsString('1 × '.$name, $html);
            $this->assertStringNotContainsString('Royal scrub', $html.' ');
            app()->setLocale($locale);
            Livewire::test(BookingShow::class, ['token' => $b->manage_token])->assertSee($name)->assertDontSee('Gommage royal')->assertDontSee('Royal scrub')->assertDontSee('Otro nombre');
        }
        app()->setLocale('fr');
        $this->assertSame('Hammam y masaje', $b->fresh()->localizedLines('ar')[0]['treatment_name'], 'Sans traduction dans la langue du lecteur : intitulé enregistré');

        // Réservation antérieure, sans intitulés enregistrés par langue : le catalogue n'est relu que s'il n'a pas été renommé.
        $old = $b->fresh();
        $quote = $old->quote;
        unset($quote['lines'][0]['treatment_names']);
        $old->forceFill(['quote' => $quote])->saveQuietly();
        $this->assertSame('Hammam y masaje', $old->fresh()->localizedLines('fr')[0]['treatment_name'], 'Soin renommé depuis : intitulé enregistré');
        $this->h->forceFill(['name_fr' => 'Hammam et massage', 'name_en' => 'Hammam and massage', 'name_es' => 'Hammam y masaje'])->saveQuietly();
        $this->assertSame('Hammam et massage', $old->fresh()->localizedLines('fr')[0]['treatment_name']);

        // Ancienne réservation faite dans une langue sans traduction : l'intitulé de repli enregistré n'est pas pris pour un renommage.
        $this->h->forceFill(['name_es' => ''])->saveQuietly();
        $quote['lines'][0]['treatment_name'] = 'Hammam et massage';
        $old->forceFill(['quote' => $quote])->saveQuietly();
        $this->assertSame('Hammam and massage', $old->fresh()->localizedLines('en')[0]['treatment_name']);
    }

    public function test_a_closed_request_shows_the_original_amount_and_zero_due_and_a_confirmation_says_payment_goes_to_the_venue(): void
    {
        $b = $this->submit($this->intent('17:00', ['treatment' => $this->h->id, 'party' => 1]))['booking'];
        $text = fn (string $event, string $locale, string $audience = 'client') => preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((new BookingMail($b->fresh(), $event, $audience))->locale($locale)->render())));
        $zero = Presentation::money(0, $b->currency);
        $total = Presentation::money($b->total, $b->currency);

        foreach (['fr' => ['Montant initial', 'Montant dû', 'Directement auprès de l’établissement'],
            'en' => ['Original amount', 'Amount due', 'Directly to the venue'],
            'es' => ['Importe inicial', 'Importe debido', 'Directamente en el establecimiento']] as $locale => [$initial, $due, $direct]) {
            foreach (['declined', 'expired', 'cancelled'] as $event) {
                $t = $text($event, $locale);
                $this->assertStringContainsString("$initial $total", $t, "$locale/$event");
                $this->assertStringContainsString("$due $zero", $t, "$locale/$event");
            }
            $this->assertStringContainsString($direct, $text('confirmed', $locale));
            $this->assertStringNotContainsString($due.' ', $text('confirmed', $locale));
            $this->assertStringNotContainsString($direct, $text('created', $locale));
        }
        $this->assertStringContainsString('Le client règle directement auprès de votre établissement', $text('confirmed', 'fr', 'partner'));

    }

    public function test_a_late_cancellation_shows_the_same_amount_in_the_terms_the_email_the_booking_and_the_partner_finances(): void
    {
        $b = $this->submit($this->intent('17:00', ['treatment' => $this->h->id, 'party' => 2]))['booking'];
        $this->bookings->accept($b->fresh());
        $this->travelTo($b->fresh()->freeCancellationUntil()->addMinute());
        $b = $this->bookings->cancel($b->fresh(), 'client')->fresh();
        $total = Presentation::money($b->total, $b->currency);

        $this->assertSame((float) $b->total, (float) $b->cancel_fee, 'Hors délai : 100 % du montant');
        $this->assertSame((float) $b->total, $b->amountDue(), 'Finances du partenaire');
        foreach (['fr' => ['Montant initial', 'Montant dû'], 'en' => ['Original amount', 'Amount due'], 'es' => ['Importe inicial', 'Importe debido']] as $locale => [$initial, $due]) {
            foreach (['client', 'partner'] as $audience) {
                $t = preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((new BookingMail($b, 'cancelled', $audience))->locale($locale)->render())));
                $this->assertStringContainsString("$initial $total", $t, "$locale/$audience");
                $this->assertStringContainsString("$due $total", $t, "$locale/$audience");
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
