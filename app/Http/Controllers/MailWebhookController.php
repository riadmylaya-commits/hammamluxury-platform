<?php

namespace App\Http\Controllers;

use App\Models\BookingNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Retours du service d'envoi (Resend ou Brevo) : message rejeté par le serveur du destinataire ou signalé comme spam.
 * Inactif tant que HL_MAIL_WEBHOOK_SECRET est vide. La dernière notification envoyée à ce destinataire passe à « bounced » :
 * elle n'est pas renvoyée (un rejet définitif se répéterait) et l'Admin est alerté une seule fois.
 */
class MailWebhookController extends Controller
{
    private const REJECTED = [
        'resend' => ['email.bounced', 'email.complained', 'email.failed', 'email.suppressed'],
        'brevo' => ['hard_bounce', 'blocked', 'spam', 'invalid_email', 'error'],
    ];

    public function __invoke(Request $request, string $provider): Response
    {
        $secret = (string) config('hl.mail_webhook_secret');
        abort_if($secret === '', 404);
        abort_unless($provider === 'resend' ? $this->signedBySvix($request, $secret) : hash_equals($secret, (string) $request->bearerToken()), 401);

        $type = (string) ($provider === 'resend' ? $request->input('type') : $request->input('event'));
        $email = $provider === 'resend' ? ($request->input('data.to.0')) : $request->input('email');
        if (! in_array($type, self::REJECTED[$provider], true) || ! is_string($email) || $email === '') {
            return response()->noContent();
        }
        // Un même retour redélivré par le service ne doit pas atteindre une autre notification du même destinataire.
        $delivery = $provider === 'resend' ? $request->header('svix-id') : $request->input('message-id');
        $seen = 'hl:mail-webhook:'.$provider.':'.sha1($delivery.'|'.$type);
        if ($delivery && ! Cache::add($seen, 1, now()->addDays(7))) {
            return response()->noContent();
        }

        $reason = mb_substr($type.' : '.(string) ($request->input('data.bounce.message') ?? $request->input('reason') ?? ''), 0, 500);

        // Rejet enregistré sous verrou (deux retours simultanés ne visent pas la même notification) ;
        // en cas d'échec d'écriture, le service pourra redélivrer le retour.
        try {
            $n = DB::transaction(function () use ($request, $provider, $email, $reason) {
                $n = $this->notification($request, $provider, $email);
                $n?->update([
                    'status' => 'bounced', 'bounced_at' => now(), 'handled_at' => null,
                    'error' => mb_substr($reason.($n->error === 'approx' ? ' (rapproché par adresse, sans identifiant)' : ''), 0, 500),
                ]);
                $n?->booking->log('notification_bounced:'.$n->event, 'system');

                return $n;
            });
        } catch (Throwable $e) {
            Cache::forget($seen);
            throw $e;
        }

        // L'alerte suit l'enregistrement : son échec ne l'annule pas (le rejet reste visible dans l'historique).
        if ($n) {
            try {
                Artisan::call('hl:alert', [
                    'subject' => '[HL] E-mail non distribué — réservation '.$n->booking->reference,
                    'body' => "Destinataire : {$n->recipient} ({$n->audience}), e-mail « {$n->event} ».\nRetour du service d'envoi : {$n->error}\n"
                        .'Le message ne sera pas renvoyé automatiquement : joindre la personne par téléphone.',
                ]);
                $n->update(['alerted_at' => now()]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response()->noContent();
    }

    /**
     * Notification visée par le retour. D'abord l'identifiant propre à l'e-mail (en-tête renvoyé par Brevo, étiquette ou
     * identifiant de message chez Resend) : le rapprochement est alors exact, même si plusieurs e-mails sont partis vers
     * la même adresse. À défaut seulement, le dernier e-mail envoyé à cette adresse, et la raison le signale.
     */
    private function notification(Request $request, string $provider, string $email): ?BookingNotification
    {
        $uid = $provider === 'brevo' ? $request->input('X-Mailin-custom') : $request->input('data.tags.hl_notification');
        $ids = array_filter([$request->input('data.email_id'), $request->input('data.message_id'), $request->input('message-id')], 'is_string');
        $ids = array_merge($ids, array_map(fn ($id) => trim($id, '<>'), $ids));

        $exact = BookingNotification::where(fn ($q) => $q
            ->when(is_string($uid) && $uid !== '', fn ($q) => $q->orWhere('uid', $uid))
            ->when($ids, fn ($q) => $q->orWhereIn('provider_message_id', $ids))
            ->when(! $ids && ! (is_string($uid) && $uid !== ''), fn ($q) => $q->whereRaw('1 = 0')))
            ->lockForUpdate()->first();
        if ($exact) {
            // Un rejet déjà enregistré pour cet e-mail (ou un e-mail pas encore marqué envoyé) n'en touche aucun autre.
            return $exact->status === 'sent' ? $exact : null;
        }

        $n = BookingNotification::where('recipient', $email)->where('status', 'sent')->latest('sent_at')->lockForUpdate()->first();

        return $n?->setAttribute('error', 'approx');
    }

    /** Signature Svix : HMAC-SHA256 de « id.horodatage.corps » avec le secret « whsec_… » (base64), tolérance de cinq minutes. */
    private function signedBySvix(Request $request, string $secret): bool
    {
        $id = (string) $request->header('svix-id');
        $ts = (string) $request->header('svix-timestamp');
        $key = base64_decode(preg_replace('/^whsec_/', '', $secret), true);
        if ($id === '' || ! ctype_digit($ts) || abs(time() - (int) $ts) > 300 || $key === false) {
            return false;
        }
        $expected = base64_encode(hash_hmac('sha256', "$id.$ts.".$request->getContent(), $key, true));
        foreach (explode(' ', (string) $request->header('svix-signature')) as $candidate) {
            if (hash_equals($expected, (string) preg_replace('/^v1,/', '', $candidate))) {
                return true;
            }
        }

        return false;
    }
}
