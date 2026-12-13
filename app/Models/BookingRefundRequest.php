<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * Demande de remboursement (partiel ou intégral) déclarée par le partenaire, avec justificatif.
 * Elle ne modifie ni la réservation ni la commission : seule l'acceptation par l'administration crée le remboursement.
 */
class BookingRefundRequest extends Model
{
    public const STATUSES = ['pending', 'accepted', 'refused'];

    /** Dossier du disque privé : jamais servi publiquement, téléchargeable par l'administration seule. */
    public const EVIDENCE_DIR = 'refund-evidence';

    public static function validEvidencePath(?string $path): bool
    {
        return is_string($path) && preg_match('#^'.self::EVIDENCE_DIR.'/[A-Za-z0-9._-]+$#', $path) === 1 && ! str_contains($path, '..')
            && Storage::disk('local')->exists($path);
    }

    protected $guarded = [];

    protected $casts = ['amount' => 'float', 'decided_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Refund requests are kept: decide them instead of deleting them.'));
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function spa(): BelongsTo
    {
        return $this->belongsTo(Spa::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(BookingRefund::class, 'refund_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
