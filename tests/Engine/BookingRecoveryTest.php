<?php

namespace Tests\Engine;

use App\Domain\Messaging\MailQuota;
use App\Jobs\SendBookingRecovery;
use App\Livewire\Site\BookingRecover;
use App\Mail\BookingRecoveryMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

/** « Retrouver ma réservation » : même réponse pour toute adresse, rien d'affiché, lien envoyé à la seule adresse de la réservation. */
class BookingRecoveryTest extends BookingFlowTestCase
{
    private function ask(string $email, int $ago = 10)
    {
        URL::defaults(['locale' => 'fr']);

        return Livewire::test(BookingRecover::class)->set('hp_started_at', now()->timestamp - $ago)->set('email', $email)->call('send');
    }

    public function test_answer_is_identical_and_shows_nothing_whether_the_address_is_known_or_not(): void
    {
        $b = $this->submit($this->intent('10:00', ['treatment' => $this->m->id, 'party' => 1]))['booking'];
        Mail::fake();
        config(['hl.mail_quota.daily' => 10]);
        $before = MailQuota::usage()['daily']['sent'];

        $known = $this->ask(' Client@Example.test ')->assertHasNoErrors()->html();
        $unknown = $this->ask('inconnu@example.test')->assertHasNoErrors()->html();
        $strip = fn (string $h) => preg_replace('/wire:(id|snapshot|effects)="[^"]*"/', '', $h);
        $this->assertSame($strip($known), $strip($unknown));
        foreach ([$b->reference, $b->manage_token, $b->last_name, $b->phone, 'HL TEST Flow'] as $secret) {
            $this->assertStringNotContainsString($secret, $known);
        }

        // Un seul e-mail, à l'adresse enregistrée, avec le lien de suivi ; rien pour l'adresse inconnue.
        Mail::assertSentCount(1);
        Mail::assertSent(BookingRecoveryMail::class, fn ($m) => $m->hasTo($b->email)
            && str_contains($m->render(), $b->manage_token) && $m->bookings->count() === 1);
        $this->assertTrue($b->events()->where('type', 'manage_link:resent')->exists());
        $this->assertSame($before + 1, MailQuota::usage()['daily']['sent'], 'Le renvoi compte pour un e-mail dans le suivi des plafonds');
    }

    public function test_revoked_or_expired_links_are_not_resent(): void
    {
        $b = $this->submit($this->intent('10:00', ['treatment' => $this->m->id, 'party' => 1]))['booking'];
        Mail::fake();
        $b->revokeManageToken();
        (new SendBookingRecovery($b->email, 'fr'))->handle();
        Mail::assertNothingSent();
    }

    public function test_requests_are_limited_silently_per_address_and_per_connection_and_robots_are_ignored(): void
    {
        $this->submit($this->intent('10:00', ['treatment' => $this->m->id, 'party' => 1]));
        Queue::fake();

        for ($i = 0; $i < SendBookingRecovery::limit('per_email_day') + 2; $i++) {
            $this->ask('client@example.test')->assertSet('sent', true)->assertHasNoErrors();
        }
        Queue::assertPushed(SendBookingRecovery::class, SendBookingRecovery::limit('per_email_day'));

        // Adresses essayées en série depuis une même connexion : au plus PER_IP demandes traitées, sans message différent.
        for ($i = 0; $i < 6; $i++) {
            $this->ask("essai$i@example.test")->assertSet('sent', true)->assertHasNoErrors();
        }
        Queue::assertPushed(SendBookingRecovery::class, SendBookingRecovery::limit('per_ip_hour'));

        RateLimiter::clear('booking-recover:ip:127.0.0.1');
        $this->ask('robot@example.test', 0)->assertSet('sent', true);
        Livewire::test(BookingRecover::class)->set('hp_started_at', now()->timestamp - 10)->set('hp_website', 'x')->set('email', 'robot2@example.test')->call('send')->assertSet('sent', true);
        Queue::assertPushed(SendBookingRecovery::class, SendBookingRecovery::limit('per_ip_hour'));
    }

    public function test_global_hourly_cap_and_page_can_be_closed(): void
    {
        $b = $this->submit($this->intent('10:00', ['treatment' => $this->m->id, 'party' => 1]))['booking'];
        Mail::fake();
        for ($i = 0; $i < SendBookingRecovery::limit('global_hour') + 3; $i++) {
            (new SendBookingRecovery($b->email, 'fr'))->handle();
        }
        Mail::assertSentCount(SendBookingRecovery::limit('global_hour'));

        $this->get('/fr/retrouver-ma-reservation')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        config(['hl.booking_recovery' => false]);
        $this->get('/fr/retrouver-ma-reservation')->assertOk()->assertSee(__('booking.recover.unavailable_title'))->assertDontSee('wire:submit', false);
        $this->get('/cgu', ['Accept-Language' => 'fr'])->assertRedirect('/fr/cgu');
        $this->get('/fr/contact')->assertOk()->assertDontSee('retrouver-ma-reservation');
    }

    public function test_recovery_stays_closed_while_mail_is_not_really_delivered(): void
    {
        $read = function (?string $mailer, ?string $flag) {
            $old = [$_ENV['MAIL_MAILER'] ?? null, $_ENV['HL_BOOKING_RECOVERY'] ?? null, $_SERVER['MAIL_MAILER'] ?? null];
            foreach (['MAIL_MAILER' => $mailer, 'HL_BOOKING_RECOVERY' => $flag] as $k => $v) {
                if ($v === null) {
                    unset($_ENV[$k], $_SERVER[$k]);
                    putenv($k);
                } else {
                    $_ENV[$k] = $_SERVER[$k] = $v;
                    putenv("$k=$v");
                }
            }
            try {
                return (require base_path('config/hl.php'))['booking_recovery'];
            } finally {
                $_ENV['MAIL_MAILER'] = $_SERVER['MAIL_MAILER'] = $old[0] ?? 'array';
                putenv('MAIL_MAILER='.($old[0] ?? 'array'));
                if ($old[1] === null) {
                    unset($_ENV['HL_BOOKING_RECOVERY'], $_SERVER['HL_BOOKING_RECOVERY']);
                    putenv('HL_BOOKING_RECOVERY');
                }
            }
        };

        $this->assertFalse($read('log', null), 'Mailer « log » : page fermée');
        $this->assertFalse($read('log', 'true'), 'Mailer « log » : fermée même si demandée');
        $this->assertFalse($read(null, null), 'Sans mailer défini : fermée');
        $this->assertTrue($read('smtp', null));
        $this->assertFalse($read('smtp', 'false'));
    }
}
