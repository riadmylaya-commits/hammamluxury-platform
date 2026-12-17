<?php

namespace App\Jobs;

use App\Mail\BookingRecoveryMail;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Renvoi des liens de suivi à l'adresse enregistrée dans la réservation — jamais à une autre adresse, jamais à l'écran.
 * Adresse inconnue ou sans réservation consultable : rien n'est envoyé.
 */
class SendBookingRecovery implements ShouldQueue
{
    use Queueable;

    /** Une seule tentative : un renvoi n'est jamais rejoué (le client peut refaire la demande). */
    public int $tries = 1;

    public const EVENT = 'manage_link:resent';

    public const MAX_BOOKINGS = 5;

    /** Plafond global par heure : une attaque répartie ne peut pas épuiser le quota du service d'envoi. */
    public const MAX_PER_HOUR = 30;

    public function __construct(public string $email, public string $locale) {}

    public function handle(): void
    {
        $bookings = Booking::where('email', $this->email)->whereNull('manage_token_revoked_at')->with('spa:id,name')
            ->latest('start_at')->limit(20)->get()
            // Comparaison stricte en PHP : la base peut tenir pour égales deux adresses distinctes (accents, selon l'interclassement).
            ->filter(fn (Booking $b) => mb_strtolower(trim((string) $b->email)) === $this->email && $b->manageLinkIsValid())->take(self::MAX_BOOKINGS)->values();
        if ($bookings->isEmpty()) {
            return;
        }
        if (RateLimiter::tooManyAttempts('booking-recover:global', self::MAX_PER_HOUR)) {
            report(new \RuntimeException('Renvoi des liens de suivi : plafond horaire atteint, demande ignorée.'));

            return;
        }
        RateLimiter::hit('booking-recover:global', 3600);

        $locale = in_array($this->locale, config('hl.prepared_locales'), true) ? $this->locale : ($bookings->first()->locale ?: 'fr');
        Mail::to($bookings->first()->email)->sendNow((new BookingRecoveryMail($bookings))->locale($locale));
        // Le premier événement porte la marque de l'e-mail : un seul e-mail compté dans le suivi des plafonds (MailQuota), quel que soit le nombre de liens.
        $bookings->each(fn (Booking $b, int $i) => $b->log(self::EVENT, 'client', $i === 0 ? ['mail' => true] : []));
    }
}
