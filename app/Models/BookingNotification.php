<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Trace par destinataire d'un e-mail de réservation : prévu → mis en file → envoyé | échoué ; « bounced » : rejeté après envoi (retour du service d'envoi).
 * « uid » identifie chaque e-mail : il part dans ses en-têtes et revient dans les retours du service d'envoi.
 */
class BookingNotification extends Model
{
    public const STATUSES = ['planned', 'queued', 'sent', 'failed', 'bounced'];

    protected $guarded = [];

    protected $casts = [
        'queued_at' => 'datetime',
        'sent_at' => 'datetime',
        'failed_at' => 'datetime',
        'bounced_at' => 'datetime',
        'alerted_at' => 'datetime',
        'handled_at' => 'datetime',
        'sending_at' => 'datetime',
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
        return $q->where(fn ($q) => $q->where('status', 'bounced')
            ->orWhere(fn ($q) => $q->where('status', 'failed')->where('attempts', '>=', self::MAX_ATTEMPTS)));
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
