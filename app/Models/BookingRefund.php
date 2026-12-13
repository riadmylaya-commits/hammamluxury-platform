<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/** Remboursement partiel déclaré : jamais modifié ni supprimé ; une erreur de saisie se corrige par une ligne d'annulation liée. */
class BookingRefund extends Model
{
    protected $guarded = [];

    protected $casts = ['amount' => 'float'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Booking refunds are append-only. Add a linked reversal.'));
        static::deleting(fn () => throw new LogicException('Booking refunds are append-only. Add a linked reversal.'));
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_id');
    }

    public function isReversal(): bool
    {
        return $this->reverses_id !== null;
    }
}
