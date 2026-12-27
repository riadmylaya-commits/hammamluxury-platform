<?php

namespace Tests\Engine;

use App\Domain\Messaging\MailQuota;
use App\Filament\Admin\Resources\MailReturnResource;
use App\Filament\Admin\Resources\MailReturnResource\Pages\ListMailReturns;
use App\Filament\Admin\Resources\UndeliveredEmailResource;
use App\Filament\Admin\Resources\UndeliveredEmailResource\Pages\ListUndeliveredEmails;
use App\Jobs\SendBookingNotification;
use App\Listeners\SendBookingNotifications;
use App\Models\BookingNotification;
use App\Models\MailReturn;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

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
        $body = json_encode(['type' => 'email.bounced', 'data' => ['to' => [$n->recipient], 'headers' => [['name' => 'X-HL-Notification', 'value' => $n->uid]], 'bounce' => ['message' => '550 mailbox unavailable']]]);

        $this->resend($body, 'whsec_'.base64_encode('autre-secret'))->assertUnauthorized();
        $this->resend($body, null, time() - 3600)->assertUnauthorized();
        $this->assertSame('sent', $n->fresh()->status);

        $this->resend($body)->assertNoContent();
        $this->assertSame('bounced', $n->fresh()->status);
        $this->assertNotNull($n->fresh()->bounced_at);
        $this->assertStringContainsString('550 mailbox unavailable', $n->fresh()->error);
        $this->assertSame($before + 1, $this->alerts());

        $other = $n->replicate()->fill(['event' => 'autre', 'uid' => null, 'provider_message_id' => null, 'status' => 'sent', 'sent_at' => now(), 'error' => null, 'alerted_at' => null]);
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
        $this->withToken('jeton-brevo')->postJson('/webhooks/mail/brevo', ['event' => 'hard_bounce', 'email' => $n->recipient, 'reason' => 'user unknown', 'X-Mailin-custom' => $n->uid])->assertNoContent();
        $this->assertSame('bounced', $n->fresh()->status);
    }

    public function test_bounce_is_matched_by_notification_identifier_not_by_address(): void
    {
        $first = $this->sentNotification();
        $second = $first->replicate()->fill(['event' => 'autre', 'uid' => null, 'provider_message_id' => null, 'sent_at' => now()->addMinute()]);
        $second->save();
        $this->assertNotSame($first->uid, $second->uid);
        config(['hl.mail_webhook_secret' => self::SECRET]);

        // Deux e-mails vers la même adresse : le rejet du premier ne marque pas le second, pourtant plus récent.
        $this->postJson('/webhooks/mail/brevo', ['event' => 'hard_bounce', 'email' => $first->recipient, 'message-id' => '<a@relay>', 'X-Mailin-custom' => $first->uid],
            ['Authorization' => 'Bearer '.self::SECRET])->assertNoContent();
        $this->assertSame('bounced', $first->fresh()->status);
        $this->assertSame('sent', $second->fresh()->status);
        $this->assertStringNotContainsString('rapproché par adresse', $first->fresh()->error);

        // Aucun identifiant reconnu : aucune réservation n'est marquée, le retour attend une vérification manuelle.
        $alerts = $this->alerts();
        $this->postJson('/webhooks/mail/brevo', ['event' => 'hard_bounce', 'email' => $first->recipient, 'message-id' => '<b@relay>'],
            ['Authorization' => 'Bearer '.self::SECRET])->assertNoContent();
        $this->assertSame('sent', $second->fresh()->status);
        $return = MailReturn::sole();
        $this->assertSame($first->recipient, $return->recipient);
        $this->assertSame([$first->booking->reference], $return->candidateReferences());
        $this->assertSame($alerts + 1, $this->alerts());
        $this->assertSame('1', MailReturnResource::getNavigationBadge());

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListMailReturns::class)->assertCanSeeTableRecords([$return])->callTableAction('handle', $return);
        $this->assertNull(MailReturnResource::getNavigationBadge());
    }

    public function test_interrupted_send_is_never_replayed(): void
    {
        $n = $this->sentNotification();
        // Arrêt du serveur après la remise, avant l'écriture de « envoyé » : la marque d'envoi est restée posée.
        $n->update(['status' => 'queued', 'sent_at' => null, 'sending_at' => now()->subMinutes(30)]);
        $before = $this->alerts();

        (new SendBookingNotification($n->id))->handle();
        $this->assertSame($before, $this->alerts(), 'aucun second e-mail');
        $this->assertSame('uncertain', $n->fresh()->status);
        $this->assertSame(SendBookingNotification::INTERRUPTED, $n->fresh()->error);
        $this->assertSame(0, SendBookingNotifications::retry());
        $this->assertSame('1', UndeliveredEmailResource::getNavigationBadge());

        // Envoi en cours dans une autre exécution : laissé à celle-ci.
        $n->fresh()->update(['status' => 'queued', 'attempts' => 0, 'sending_at' => now()]);
        (new SendBookingNotification($n->id))->handle();
        $this->assertSame($before, $this->alerts());
        $this->assertSame('queued', $n->fresh()->status);
    }

    public function test_admin_authorises_one_resend_of_an_uncertain_email(): void
    {
        $n = $this->sentNotification();
        $n->update(['status' => 'queued', 'sent_at' => null, 'sending_at' => now()->subMinutes(30)]);
        (new SendBookingNotification($n->id))->handle();
        $n->refresh();
        $this->assertSame('uncertain', $n->status);
        $uid = $n->uid;
        $before = $this->alerts();

        // Rien ne repart sans décision : ni la relance automatique, ni une nouvelle exécution du job.
        $this->assertSame(0, SendBookingNotifications::retry());
        (new SendBookingNotification($n->id))->handle();
        $this->assertSame($before, $this->alerts());

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListUndeliveredEmails::class)->assertCanSeeTableRecords([$n])
            ->assertTableActionVisible('resend', $n)->callTableAction('resend', $n);

        $n->refresh();
        $this->assertSame('sent', $n->status, 'le renvoi autorisé est parti (file synchrone en test)');
        $this->assertSame($before + 1, $this->alerts(), 'un seul e-mail');
        $this->assertNotSame($uid, $n->uid, 'nouvel identifiant pour le nouvel envoi');
        $this->assertSame($admin->id, $n->resent_by);
        $event = $n->booking->events()->where('type', 'notification_resent:'.$n->event)->sole();
        $this->assertSame($admin->id, $event->payload['admin_id']);

        // Protection contre les doublons : une seconde autorisation est refusée, même si l'envoi redevient incertain.
        $this->assertFalse($n->authorizeResend($admin));
        $n->update(['status' => 'uncertain']);
        $this->assertFalse($n->fresh()->canBeResent());
        $this->assertFalse($n->fresh()->authorizeResend($admin));
        $this->assertSame($before + 1, $this->alerts());

        // Une adresse rejetée par la messagerie du destinataire n'est jamais renvoyée.
        $n->update(['status' => 'bounced', 'resent_at' => null]);
        $this->assertFalse($n->fresh()->authorizeResend($admin));
    }

    public function test_blocked_former_test_email_is_never_resent_by_hand_by_retry_or_by_the_job(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $n = $this->sentNotification();
        $before = $this->alerts();
        $n->update(['status' => 'failed', 'sent_at' => null, 'attempts' => BookingNotification::MAX_ATTEMPTS, 'failed_at' => now(), 'error' => '550']);
        $this->assertTrue($n->fresh()->canBeResent());
        $n->forceFill(['resend_blocked_at' => now()])->save();

        // Administration : l'e-mail reste listé avec son motif, sans bouton de renvoi ; le serveur refuse aussi.
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListUndeliveredEmails::class)->assertCanSeeTableRecords([$n])->assertTableActionHidden('resend', $n)
            ->assertSee(__('admin.undelivered_resend_blocked'));
        $this->assertFalse($n->fresh()->canBeResent());
        $this->assertFalse($n->fresh()->authorizeResend($admin));

        // Reprise automatique, même avec des tentatives restantes, et appel direct de l'envoi : rien ne part.
        $n->update(['attempts' => 0]);
        $this->assertSame(0, SendBookingNotifications::retry());
        $this->assertTrue(BookingNotification::undelivered()->whereKey($n->id)->exists(), 'reste visible : plus aucune reprise ne le fera aboutir');
        $n->update(['status' => 'queued']);
        (new SendBookingNotification($n->id))->handle();

        $n->refresh();
        $this->assertSame('queued', $n->status, 'l’envoi n’a pas eu lieu');
        $this->assertNull($n->sent_at);
        $this->assertNull($n->resent_at);
        $this->assertSame('550', $n->error, 'l’historique est conservé');
        $this->assertSame($before, $this->alerts(), 'aucun e-mail');
    }

    public function test_uncertain_email_is_not_resent_once_bounced_or_superseded(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Le service d'envoi signale un rejet pour un envoi à remise incertaine : il devient « rejeté », non renvoyable.
        $n = $this->sentNotification();
        config(['hl.mail_webhook_secret' => self::SECRET]);
        $n->update(['status' => 'uncertain', 'sent_at' => null]);
        $this->resend(json_encode(['type' => 'email.bounced', 'data' => ['to' => [$n->recipient], 'headers' => [['name' => 'X-HL-Notification', 'value' => $n->uid]], 'bounce' => ['message' => '550']]]))->assertNoContent();
        $this->assertSame('bounced', $n->fresh()->status);
        $this->assertFalse($n->fresh()->authorizeResend($admin));

        // Un e-mail plus récent au même destinataire (la réservation a changé d'état) : l'ancien n'est plus renvoyable.
        $n->refresh()->update(['status' => 'uncertain']);
        $this->assertTrue($n->fresh()->canBeResent());
        $n->replicate()->fill(['event' => 'cancelled', 'uid' => null, 'provider_message_id' => null, 'status' => 'sent'])->save();
        $this->assertFalse($n->fresh()->canBeResent());
        $this->assertFalse($n->fresh()->authorizeResend($admin));
        $this->assertSame('uncertain', $n->fresh()->status);
    }

    public function test_quota_alerts_at_each_threshold_and_defers_non_priority_emails(): void
    {
        $n = $this->sentNotification();
        config(['hl.mail_quota.daily' => 100]);
        // Complète le nombre d'e-mails envoyés aujourd'hui jusqu'à $total.
        $fill = function (int $total) use ($n) {
            for ($i = MailQuota::usage()['daily']['sent']; $i < $total; $i++) {
                BookingNotification::create(['booking_id' => $n->booking_id, 'event' => 'essai'.$i, 'audience' => 'client', 'recipient' => $n->recipient, 'status' => 'sent', 'sent_at' => now()]);
            }
        };
        $fill(79);
        $before = $this->alerts();
        $this->artisan('hl:mail-quota --alert')->assertSuccessful();
        $this->assertSame($before, $this->alerts(), 'aucune alerte sous 80 %');

        $fill(80);
        $this->assertSame(80, MailQuota::usage()['daily']['level']);
        $this->assertFalse(MailQuota::reserved());
        $this->artisan('hl:mail-quota --alert')->assertFailed();
        $this->artisan('hl:mail-quota --alert')->assertFailed();
        $this->assertSame($before + 1, $this->alerts(), 'une alerte à 80 %');

        $fill(90);
        $this->assertSame(90, MailQuota::usage()['daily']['level']);
        $this->assertTrue(MailQuota::reserved());
        $this->artisan('hl:mail-quota --alert')->assertFailed();
        $this->artisan('hl:mail-quota --alert')->assertFailed();
        $this->assertSame($before + 2, $this->alerts(), 'une alerte à 90 %');

        // Réserve entamée : l'invitation à l'avis attend, l'e-mail de réservation part.
        $invite = BookingNotification::create(['booking_id' => $n->booking_id, 'event' => SendBookingNotification::REVIEW_INVITE, 'audience' => 'client', 'recipient' => $n->recipient, 'status' => 'queued']);
        (new SendBookingNotification($invite->id))->handle();
        $this->assertSame('planned', $invite->fresh()->status);
        $this->assertSame(SendBookingNotification::DEFERRED, $invite->fresh()->error);
        // Différée depuis plus longtemps que la fenêtre de reprise : toujours reprise (elle n'a jamais été tentée).
        $invite->forceFill(['created_at' => now()->subHours(config('hl.notification_retry_hours') + 24)])->save();
        SendBookingNotifications::retry();
        $this->assertNotNull($invite->fresh()->queued_at);
        $this->assertSame(0, $invite->fresh()->attempts);
        $n->update(['status' => 'queued', 'sent_at' => null]);
        (new SendBookingNotification($n->id))->handle();
        $this->assertSame('sent', $n->fresh()->status);
        $this->assertSame($before + 3, $this->alerts(), 'e-mail prioritaire envoyé');

        $fill(100);
        $u = MailQuota::usage()['daily'];
        $this->assertSame(100, $u['level']);
        $this->assertTrue($u['reached']);
        $this->artisan('hl:mail-quota --alert')->assertFailed();
        $this->artisan('hl:mail-quota --alert')->assertFailed();
        $this->assertSame($before + 4, $this->alerts(), 'une alerte à 100 %');
    }

    public function test_quota_alert_is_sent_once_before_the_limit(): void
    {
        $n = $this->sentNotification();
        $this->artisan('hl:mail-quota --alert')->assertSuccessful();
        config(['hl.mail_quota.daily' => 1]);
        $before = $this->alerts();
        $this->artisan('hl:mail-quota --alert')->assertFailed();
        $this->artisan('hl:mail-quota --alert')->assertFailed();
        $this->assertSame($before + 1, $this->alerts());
        $this->assertTrue(MailQuota::usage()['daily']['warn']);
    }

    public function test_sent_email_carries_the_notification_identifier(): void
    {
        $n = $this->sentNotification();
        $n->update(['status' => 'queued', 'sent_at' => null]);
        $before = $this->alerts();
        (new SendBookingNotification($n->id))->handle();

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->all();
        $headers = end($messages)->getOriginalMessage()->getHeaders();
        $this->assertSame($before + 1, count($messages));
        $this->assertSame($n->uid, $headers->get('X-Mailin-custom')->getBodyAsString());
        $this->assertSame($n->uid, $headers->get('X-HL-Notification')->getBodyAsString());
        $this->assertNotNull($n->fresh()->provider_message_id);
    }

    public function test_admin_sees_undelivered_emails_until_handled(): void
    {
        $n = $this->sentNotification();
        $this->assertNull(UndeliveredEmailResource::getNavigationBadge());
        $n->update(['status' => 'bounced', 'bounced_at' => now(), 'error' => '550']);
        $this->assertSame('1', UndeliveredEmailResource::getNavigationBadge());

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListUndeliveredEmails::class)
            ->assertCanSeeTableRecords([$n])->callTableAction('handle', $n);
        $this->assertNotNull($n->fresh()->handled_at);
        $this->assertNull(UndeliveredEmailResource::getNavigationBadge());
    }
}
