<?php

namespace Tests\Engine;

use App\Listeners\SendBookingNotifications;
use App\Models\BookingNotification;
use Illuminate\Support\Facades\Mail;

/** Retours du service d'envoi : fermé sans secret, authentifié, rejet → « bounced », une alerte, réservation toujours consultable. */
class MailWebhookTest extends BookingFlowTestCase
{
    private const SECRET = 'whsec_c2VjcmV0LWRlLXRlc3QtaGFtbWFtbHV4dXJ5';

    private function sentNotification(): BookingNotification
    {
        config(['mail.default' => 'array', 'hl.alert_email' => 'alerte@hammamluxury.test']);
        app()->forgetInstance('mail.manager');
        Mail::clearResolvedInstances();
        $b = $this->submit($this->intent('10:00', ['treatment' => $this->m->id, 'party' => 1]))['booking'];
        $n = BookingNotification::where('booking_id', $b->id)->where('audience', 'client')->firstOrFail();
        $n->update(['status' => 'sent', 'sent_at' => now()]);

        return $n;
    }

    private function alerts(): int
    {
        return count(app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->all());
    }

    private function resend(string $body, ?string $secret = null, ?int $ts = null)
    {
        $ts ??= time();
        $key = base64_decode(substr($secret ?? self::SECRET, 6));
        $sig = base64_encode(hash_hmac('sha256', "msg_1.$ts.$body", $key, true));

        return $this->call('POST', '/webhooks/mail/resend', [], [], [], [
            'HTTP_SVIX_ID' => 'msg_1', 'HTTP_SVIX_TIMESTAMP' => (string) $ts, 'HTTP_SVIX_SIGNATURE' => "v1,$sig", 'CONTENT_TYPE' => 'application/json',
        ], $body);
    }

    public function test_endpoint_is_closed_without_secret(): void
    {
        config(['hl.mail_webhook_secret' => '']);
        $this->postJson('/webhooks/mail/resend', ['type' => 'email.bounced'])->assertNotFound();
        $this->postJson('/webhooks/mail/brevo', ['event' => 'hard_bounce'])->assertNotFound();
    }

    public function test_resend_bounce_marks_notification_and_alerts_once(): void
    {
        $n = $this->sentNotification();
        config(['hl.mail_webhook_secret' => self::SECRET]);
        $before = $this->alerts();
        $body = json_encode(['type' => 'email.bounced', 'data' => ['to' => [$n->recipient], 'bounce' => ['message' => '550 mailbox unavailable']]]);

        $this->resend($body, 'whsec_'.base64_encode('autre-secret'))->assertUnauthorized();
        $this->resend($body, null, time() - 3600)->assertUnauthorized();
        $this->assertSame('sent', $n->fresh()->status);

        $this->resend($body)->assertNoContent();
        $this->assertSame('bounced', $n->fresh()->status);
        $this->assertNotNull($n->fresh()->bounced_at);
        $this->assertStringContainsString('550 mailbox unavailable', $n->fresh()->error);
        $this->assertSame($before + 1, $this->alerts());

        $other = $n->replicate()->fill(['event' => 'autre', 'status' => 'sent', 'sent_at' => now(), 'error' => null, 'alerted_at' => null]);
        $other->save();
        $this->resend($body)->assertNoContent();
        $this->assertSame('sent', $other->fresh()->status, 'un retour redélivré ne touche pas une autre notification du même destinataire');
        $this->assertSame($before + 1, $this->alerts(), 'un second retour pour le même message n’alerte pas de nouveau');
        $this->assertSame(0, SendBookingNotifications::retry(), 'un rejet définitif n’est pas renvoyé');

        // La réservation reste consultable par son lien, sans l'e-mail.
        $this->get('/fr/reservation/'.$n->booking->manage_token)->assertOk()->assertSee($n->booking->reference);
    }

    public function test_brevo_requires_bearer_token_and_ignores_other_events(): void
    {
        $n = $this->sentNotification();
        config(['hl.mail_webhook_secret' => 'jeton-brevo']);

        $this->postJson('/webhooks/mail/brevo', ['event' => 'hard_bounce', 'email' => $n->recipient])->assertUnauthorized();
        $this->withToken('jeton-brevo')->postJson('/webhooks/mail/brevo', ['event' => 'delivered', 'email' => $n->recipient])->assertNoContent();
        $this->assertSame('sent', $n->fresh()->status);
        $this->withToken('jeton-brevo')->postJson('/webhooks/mail/brevo', ['event' => 'hard_bounce', 'email' => $n->recipient, 'reason' => 'user unknown'])->assertNoContent();
        $this->assertSame('bounced', $n->fresh()->status);
    }
}
