<?php

namespace Tests\Feature;

use Tests\TestCase;

class MailReplyToTest extends TestCase
{
    /** Expéditeur no-reply@ : chaque e-mail automatique doit offrir une adresse de réponse. */
    public function test_every_mailable_declares_a_reply_to_address(): void
    {
        $files = glob(app_path('Mail/*.php'));
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $this->assertStringContainsString('replyTo:', file_get_contents($file), basename($file));
        }
    }
}
