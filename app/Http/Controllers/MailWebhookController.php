<?php

namespace App\Http\Controllers;

use App\Models\BookingNotification;
use App\Models\MailReturn;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Retours du service d'envoi (Resend ou Brevo) : message rejeté par le serveur du destinataire ou signalé comme spam.
 * Inactif tant que HL_MAIL_WEBHOOK_SECRET est vide. La notification désignée par l'identifiant de l'e-mail passe à « bounced » :
 * elle n'est pas renvoyée (un rejet définitif se répéterait) et l'Admin est alerté une seule fois. Sans identifiant reconnu,
 * le retour est consigné dans mail_returns pour vérification manuelle : aucune réservation n'est marquée.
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
            $n = DB::transaction(function () use ($request, $provider, $email, $type, $reason, $delivery) {
                $n = $this->notification($request, $provider);
                if ($n === null) {
                    // Aucun identifiant reconnu : rien n'est attribué à une réservation, l'administrateur vérifie à la main.
                    return MailReturn::create(['provider' => $provider, 'recipient' => mb_substr($email, 0, 255), 'type' => mb_substr($type, 0, 60),
                        'reason' => $reason, 'provider_ref' => is_string($delivery) ? mb_substr($delivery, 0, 255) : null]);
                }
                if (! in_array($n->status, ['sent', 'uncertain'], true)) {
                    // Rejet déjà enregistré pour cet e-mail (ou e-mail pas encore parti) : aucun autre n'est touché.
                    // Un envoi à remise incertaine est tranché par le rejet : il devient « rejeté », non renvoyable.
                    return null;
                }
                $n->update(['status' => 'bounced', 'bounced_at' => now(), 'handled_at' => null, 'error' => $reason]);
                $n->booking->log('notification_bounced:'.$n->event, 'system');

                return $n;
            });
        } catch (Throwable $e) {
            Cache::forget($seen);
            throw $e;
        }

        // L'alerte suit l'enregistrement : son échec ne l'annule pas (le rejet reste visible dans l'administration).
        try {
            if ($n instanceof BookingNotification) {
                Artisan::call('hl:alert', [
                    'subject' => '[HL] E-mail non distribué — réservation '.$n->booking->reference,
                    'body' => "Destinataire : {$n->recipient} ({$n->audience}), e-mail « {$n->event} ».\nRetour du service d'envoi : {$n->error}\n"
                        .'Le message ne sera pas renvoyé automatiquement : joindre la personne par téléphone.',
                ]);
                $n->update(['alerted_at' => now()]);
            } elseif ($n instanceof MailReturn) {
                Artisan::call('hl:alert', [
                    'subject' => '[HL] Rejet d’e-mail à vérifier — aucune réservation attribuée',
                    'body' => "Adresse : {$n->recipient}.\nRetour du service d'envoi : {$n->reason}\n"
                        ."Ce retour ne portait pas d'identifiant d'e-mail : aucune réservation n'a été marquée.\n"
                        .'À vérifier dans l’administration, page « Rejets à vérifier ».',
                ]);
            }
        } catch (Throwable $e) {
            report($e);
        }

        return response()->noContent();
    }

    /**
     * Notification désignée par le retour, uniquement par un identifiant propre à l'e-mail : en-tête renvoyé par Brevo,
     * étiquette, en-tête ou identifiant de message chez Resend. Jamais par l'adresse seule : plusieurs e-mails, de plusieurs
     * réservations, peuvent être partis vers la même adresse.
     */
    private function notification(Request $request, string $provider): ?BookingNotification
    {
        $uids = [$provider === 'brevo' ? $request->input('X-Mailin-custom') : $request->input('data.tags.hl_notification')];
        foreach ((array) $request->input('data.headers', []) as $h) {
            if (is_array($h) && strcasecmp((string) ($h['name'] ?? ''), 'X-HL-Notification') === 0) {
                $uids[] = $h['value'] ?? null;
            }
        }
        $uids = array_values(array_filter($uids, fn ($u) => is_string($u) && $u !== ''));
        $ids = array_filter([$request->input('data.email_id'), $request->input('data.message_id'), $request->input('message-id')], fn ($i) => is_string($i) && $i !== '');
        $ids = array_values(array_unique(array_merge($ids, array_map(fn ($id) => trim($id, '<>'), $ids))));
        if (! $uids && ! $ids) {
            return null;
        }

        $found = BookingNotification::where(fn ($q) => $q
            ->when($uids, fn ($q) => $q->orWhereIn('uid', $uids))
            ->when($ids, fn ($q) => $q->orWhereIn('provider_message_id', $ids)))
            ->lockForUpdate()->get();

        // Deux e-mails différents désignés par un même retour : incertain, donc vérification manuelle.
        return $found->count() === 1 ? $found->first() : null;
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
