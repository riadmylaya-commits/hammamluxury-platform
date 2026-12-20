<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingEvent extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['payload' => 'array', 'created_at' => 'datetime'];

    /** Libellé d'historique : « demande » tant que l'établissement n'a pas confirmé, « réservation » ensuite. */
    public function label(): string
    {
        $key = $this->type;
        if ($this->type === 'created' && ($this->payload['status'] ?? 'waiting') !== 'waiting') {
            $key = 'created:booking';
        } elseif ($this->type === 'cancelled' && ! $this->booking?->confirmed_at) {
            $key = 'cancelled:request';
        } elseif (preg_match('/^(notification_resent|notification_handled):/', $this->type, $m)) {
            $key = $m[1];
        } elseif (str_starts_with($this->type, 'notified:') && ($this->payload['simulated'] ?? false)) {
            // « E-mails envoyés (demande) » → « E-mails non expédiés … : demande » : l'envoi est coupé (transport log), rien n'est parti.
            $what = preg_match('/\(([^)]+)\)/u', __('partner.events')[$this->type] ?? '', $m) ? ' : '.$m[1] : '';

            return __('partner.events')['notified_simulated'].$what;
        }

        return __('partner.events')[$key] ?? $this->type;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
