<?php

namespace Tests\Engine;

use App\Mail\BookingMail;

class MailRtlTest extends BookingFlowTestCase
{
    public function test_arabic_emails_are_laid_out_right_to_left_and_other_languages_are_unchanged(): void
    {
        $b = $this->submit($this->intent('17:00', ['treatment' => $this->h->id, 'party' => 1]))['booking'];

        config(['hl.offered_locales' => ['fr', 'en', 'es', 'ar']]); // arabe suspendu : rétabli ici pour garder son rendu sous contrôle en vue d'une réactivation
        $arabic = (new BookingMail($b, 'created', 'client'))->locale('ar')->render();
        $this->assertStringContainsString('lang="ar" dir="rtl"', $arabic);
        $this->assertMatchesRegularExpression('/<h1[^>]*text-align: right/', $arabic, 'Titre aligné à droite');
        $this->assertMatchesRegularExpression('/<p[^>]*text-align: right/', $arabic, 'Paragraphes alignés à droite');

        $french = (new BookingMail($b, 'created', 'client'))->locale('fr')->render();
        $this->assertStringContainsString('lang="fr" dir="ltr"', $french);
        $this->assertStringNotContainsString('text-align: right', $french, 'Le français garde la présentation habituelle');
    }
}
