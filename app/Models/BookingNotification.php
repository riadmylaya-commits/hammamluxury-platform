<?php

namespace App\Models;

use App\Jobs\SendBookingNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Trace par destinataire d'un e-mail de réservation : prévu → mis en file → envoyé | échoué ; « bounced » : rejeté après envoi (retour du service d'envoi) ;
 * « uncertain » : envoi interrompu par une panne, remise inconnue — jamais renvoyé sans décision d'un administrateur.
 * « uid » identifie chaque e-mail : il part dans ses en-têtes et revient dans les retours du service d'envoi.
 */
class BookingNotification extends Model
{
    public const STATUSES = ['planned', 'queued', 'sent', 'failed', 'bounced', 'uncertain'];

    protected $guarded = [];

    protected $casts = [
        'queued_at' => 'datetime',
        'sent_at' => 'datetime',
        'failed_at' => 'datetime',
        'bounced_at' => 'datetime',
        'alerted_at' => 'datetime',
        'handled_at' => 'datetime',
        'sending_at' => 'datetime',
        'resent_at' => 'datetime',
        'resend_blocked_at' => 'datetime',
    ];

    /** Nombre de tentatives au-delà duquel un échec est définitif (voir hl:notifications-retry). */
    public const MAX_ATTEMPTS = 5;

    protected static function booted(): void
    {
        static::creating(fn (self $n) => $n->uid ??= (string) Str::uuid());
    }

    /** E-mails qui n'ont pas atteint leur destinataire et dont personne ne s'est encore occupé. */
    public function scopeUndelivered(Builder $q): Builder
    {
        return $q->where(fn ($q) => $q->whereIn('status', ['bounced', 'uncertain'])
            ->orWhere(fn ($q) => $q->where('status', 'failed')
                ->where(fn ($q) => $q->where('attempts', '>=', self::MAX_ATTEMPTS)->orWhereNotNull('resend_blocked_at'))));
    }

    /** Événements dont l'e-mail attend lorsque la réserve du plafond d'envoi est entamée (hl.mail_quota.reserve_percent). */
    public const DEFERRABLE = ['review_invite'];

    /** Un renvoi manuel n'est possible qu'une fois, et jamais pour une adresse rejetée par la messagerie du destinataire. */
    public function canBeResent(): bool
    {
        return $this->resent_at === null && $this->resend_blocked_at === null && ! $this->superseded()
            && ($this->status === 'uncertain' || ($this->status === 'failed' && $this->attempts >= self::MAX_ATTEMPTS));
    }

    /** Un e-mail plus récent existe pour le même destinataire : la réservation a changé d'état, renvoyer celui-ci annoncerait une situation périmée. */
    public function superseded(): bool
    {
        return static::where('booking_id', $this->booking_id)->where('audience', $this->audience)->where('id', '>', $this->id)->exists();
    }

    /**
     * Renvoi autorisé par un administrateur. La bascule est faite en une seule écriture conditionnelle : deux validations
     * simultanées ne produisent qu'un envoi. Le nouvel envoi porte un nouvel identifiant.
     */
    public function authorizeResend(User $admin): bool
    {
        if ($this->resend_blocked_at !== null || $this->superseded()) {
            return false;
        }
        $claimed = static::whereKey($this->id)->whereNull('resent_at')->whereNull('resend_blocked_at')
            ->where(fn ($q) => $q->where('status', 'uncertain')->orWhere(fn ($q) => $q->where('status', 'failed')->where('attempts', '>=', self::MAX_ATTEMPTS)))
            ->update([
                'status' => 'queued', 'queued_at' => now(), 'resent_at' => now(), 'resent_by' => $admin->id, 'uid' => (string) Str::uuid(),
                'attempts' => 0, 'sending_at' => null, 'failed_at' => null, 'error' => null, 'alerted_at' => null, 'handled_at' => null,
            ]);
        if (! $claimed) {
            return false;
        }
        $this->refresh();
        $this->booking->log('notification_resent:'.$this->event, 'admin', ['admin_id' => $admin->id, 'recipient' => $this->recipient, 'audience' => $this->audience]);
        SendBookingNotification::dispatch($this->id);

        return true;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
