<?php

namespace App\Jobs;

use App\Domain\Messaging\MailQuota;
use App\Mail\BookingMail;
use App\Mail\ReviewInviteMail;
use App\Models\BookingNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Envoi d'une notification de réservation à un destinataire ; l'état est écrit après l'envoi réel, jamais avant.
 * L'événement « review_invite » (client) porte l'invitation à laisser un avis : même trace, même reprise.
 */
class SendBookingNotification implements ShouldQueue
{
    use Queueable;

    public const REVIEW_INVITE = 'review_invite';

    public int $tries = 3;

    public int $backoff = 60;

    /** Minutes pendant lesquelles un envoi marqué « en cours » est laissé à l'exécution qui l'a commencé. */
    public const SENDING_GRACE = 10;

    public const INTERRUPTED = 'Envoi interrompu avant confirmation : remise incertaine, non renvoyé automatiquement. Vérifier auprès du destinataire.';

    public const DEFERRED = 'Différé : réserve du plafond d’envoi entamée. Repris automatiquement.';

    public function __construct(public int $notificationId) {}

    public function handle(): void
    {
        $n = BookingNotification::with('booking.spa.partner.user', 'booking.review')->find($this->notificationId);
        // Renvoi bloqué (ancien e-mail d'essai) : la trace reste, rien ne repart, quel que soit le chemin d'appel.
        if (! $n || $n->resend_blocked_at !== null || in_array($n->status, ['sent', 'bounced', 'uncertain'], true)) {
            return;
        }
        // Réserve du plafond entamée : les e-mails non prioritaires attendent, la marge restante sert aux e-mails de réservation.
        if ($n->sending_at === null && in_array($n->event, BookingNotification::DEFERRABLE, true) && MailQuota::reserved()) {
            $n->update(['status' => 'planned', 'error' => self::DEFERRED]); // repris par hl:notifications-retry

            return;
        }
        // Marque posée avant la remise : si le serveur s'arrête entre la remise et l'écriture de « envoyé », la reprise
        // trouve la marque et ne renvoie pas (le client ne reçoit jamais deux fois le même e-mail).
        if (! BookingNotification::whereKey($n->id)->whereNull('sending_at')->whereNotIn('status', ['sent', 'bounced', 'uncertain'])->update(['sending_at' => now()])) {
            $n->refresh();
            if (in_array($n->status, ['sent', 'bounced', 'uncertain'], true)) {
                return;
            }
            if ($n->sending_at?->gt(now()->subMinutes(self::SENDING_GRACE))) {
                $this->release(self::SENDING_GRACE * 60); // un autre envoi du même e-mail est peut-être en cours

                return;
            }
            $n->update(['status' => 'uncertain', 'attempts' => BookingNotification::MAX_ATTEMPTS, 'failed_at' => now(), 'error' => self::INTERRUPTED]);
            $n->booking->log('notification_failed:'.$n->event, 'system');

            return;
        }
        $n->refresh();
        $booking = $n->booking;
        $locale = $n->audience === 'partner' ? ($booking->spa->decisionUser()?->locale ?: 'fr') : ($booking->locale ?: 'fr');

        try {
            // L'identifiant de la notification part dans les en-têtes : le service d'envoi le renvoie avec un rejet (Brevo : X-Mailin-custom).
            $uid = $n->uid ?? tap((string) Str::uuid(), fn ($u) => $n->update(['uid' => $u]));
            $sent = Mail::to($n->recipient)->sendNow($this->mailable($n)->locale($locale)->withSymfonyMessage(function ($m) use ($uid) {
                $m->getHeaders()->addTextHeader('X-HL-Notification', $uid);
                $m->getHeaders()->addTextHeader('X-Mailin-custom', $uid);
            }));
        } catch (Throwable $e) {
            // Refus explicite du serveur d'envoi : rien n'est parti, la marque est levée pour permettre la reprise.
            $n->update(['status' => 'failed', 'attempts' => $n->attempts + 1, 'failed_at' => now(), 'sending_at' => null, 'error' => mb_substr($e->getMessage(), 0, 500)]);
            if (! $booking->events()->where('type', 'notification_failed:'.$n->event)->exists()) {
                $booking->log('notification_failed:'.$n->event, 'system');
            }
            throw $e;
        }

        $n->update(['status' => 'sent', 'attempts' => $n->attempts + 1, 'sent_at' => now(), 'sending_at' => null, 'error' => null, 'provider_message_id' => $sent?->getMessageId()]);
        // L'historique n'indique « e-mail envoyé » qu'après remise effective au serveur d'envoi.
        if (! $booking->events()->where('type', 'notified:'.$n->event)->exists()) {
            // Transport « log » : le message est écrit dans le journal du serveur, rien n'est expédié ; l'historique le dit.
            $booking->log('notified:'.$n->event, 'system', config('mail.mailers.'.config('mail.default').'.transport') === 'log' ? ['simulated' => true] : []);
        }
    }

    private function mailable(BookingNotification $n): BookingMail|ReviewInviteMail
    {
        if ($n->event === self::REVIEW_INVITE) {
            $review = $n->booking->review ?? throw new \RuntimeException('Invitation à l’avis sans avis associé (réservation '.$n->booking->reference.')');

            return new ReviewInviteMail($review);
        }

        return new BookingMail($n->booking, $n->event, $n->audience);
    }

    public function failed(Throwable $e): void
    {
        BookingNotification::whereKey($this->notificationId)->whereNotIn('status', ['sent', 'bounced', 'uncertain'])
            ->update(['status' => 'failed', 'failed_at' => now(), 'error' => mb_substr($e->getMessage(), 0, 500)]);
    }
}
