<?php

namespace Tests\Engine;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Liste blanche des destinataires hors production : aucun e-mail réel vers une adresse non validée. */
class RecipientAllowlistTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Transport réel injoignable : si le garde laisse passer, l'échec vient de la connexion, pas du garde.
        config(['mail.mailers.real' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1], 'mail.default' => 'real']);
    }

    protected function tearDown(): void
    {
        app()->detectEnvironment(fn () => 'testing');
        parent::tearDown();
    }

    private function send(string ...$to): ?string
    {
        try {
            Mail::raw('Essai', fn ($m) => $m->to($to)->subject('Essai'));
        } catch (\Throwable $e) {
            return $e->getMessage();
        }

        return null;
    }

    public function test_real_transport_refuses_everything_while_the_list_is_empty(): void
    {
        config(['hl.mail_allowlist' => []]);
        $this->assertStringContainsString('liste blanche', $this->send('client@example.test'));
    }

    public function test_one_unlisted_recipient_blocks_the_whole_message(): void
    {
        config(['hl.mail_allowlist' => ['valide@example.test']]);
        $this->assertStringContainsString('liste blanche', $this->send('valide@example.test', 'autre@example.test'));
        $this->assertStringNotContainsString('liste blanche', (string) $this->send('Valide@Example.test'));
    }

    public function test_copy_and_blind_copy_recipients_are_checked_too(): void
    {
        config(['hl.mail_allowlist' => ['admin@hammamluxury.com', 'contact@hammamluxury.com']]);
        foreach (['cc', 'bcc'] as $field) {
            try {
                Mail::raw('Essai', fn ($m) => $m->to('admin@hammamluxury.com')->{$field}('autre@example.test')->subject('Essai'));
                $error = '';
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
            $this->assertStringContainsString('liste blanche', $error, "Destinataire en $field hors liste : refus attendu");
        }
        try {
            Mail::raw('Essai', fn ($m) => $m->to('admin@hammamluxury.com')->cc('contact@hammamluxury.com')->subject('Essai'));
            $error = '';
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
        $this->assertStringNotContainsString('liste blanche', $error);
    }

    public function test_inert_transports_and_production_are_not_filtered(): void
    {
        config(['hl.mail_allowlist' => [], 'mail.default' => 'array']);
        $this->assertNull($this->send('client@example.test'));

        config(['mail.default' => 'real']);
        app()->detectEnvironment(fn () => 'production');
        $this->assertStringNotContainsString('liste blanche', (string) $this->send('client@example.test'));
    }
}
