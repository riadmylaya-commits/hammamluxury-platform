<?php

namespace App\Models;

use App\Domain\Policy\CancellationPolicy;
use App\Support\TestMode;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    public const STATUSES = ['waiting', 'confirmed', 'declined', 'cancelled', 'expired', 'completed', 'no_show', 'partner_no_show'];

    public const SOURCES = ['online', 'partner'];

    public const CHANNELS = ['phone', 'whatsapp', 'walk_in', 'email', 'other'];

    /** Canal enregistré automatiquement pour une saisie directe par l'établissement (le formulaire ne le demande plus). */
    public const OFFLINE_DEFAULT_CHANNEL = 'other';

    public const PAYMENT_STATUSES = ['on_site', 'paid', 'partial', 'refunded'];

    /** Statuts qui ne consomment plus de capacité. */
    public const INACTIVE_STATUSES = ['declined', 'cancelled', 'expired', 'no_show', 'partner_no_show'];

    /** Fenêtre (heures après la fin prévue) pendant laquelle le partenaire peut déclarer lui-même un no-show. */
    public const NO_SHOW_WINDOW_HOURS = 4;

    protected $guarded = [];

    protected $hidden = ['intent_token_hash'];

    protected $casts = [
        'intent_expires_at' => 'immutable_datetime',
        'quote' => 'array', 'last_minute' => 'bool',
        'start_at' => 'immutable_datetime', 'end_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime',
        'expiration_notified_at' => 'datetime',
        'arbitration_required_at' => 'datetime',
        'manage_token_revoked_at' => 'datetime',
        'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime',
        'no_show_at' => 'datetime', 'contact_revealed_at' => 'datetime',
        'total' => 'float', 'commissionable_amount' => 'float', 'commission_pct' => 'float', 'commission_amount' => 'float',
        'no_show_fee' => 'float', 'no_show_fee_waived' => 'bool', 'is_test' => 'bool',
        'standard_total' => 'float', 'cancel_fee' => 'float', 'cancellation_hours' => 'int', 'nr_discount_pct' => 'int',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $b) {
            $b->reference ??= self::newReference();
            $b->manage_token ??= Str::random(48);
            // Fiche fictive : toute réservation y est un essai, sans marquage à la main.
            // Fiche réelle : seulement pendant le mode essai ouvert par un administrateur connecté, et pour une demande du parcours client.
            // Une réservation saisie par l'établissement (téléphone, sur place) reste réelle et retient son créneau.
            if ($b->spa?->is_demo || (TestMode::active() && $b->source !== 'partner')) {
                $b->is_test = true;
            }
        });
        // L'empreinte de connexion ne sert qu'au plafond de demandes et au refus des doublons : elle est effacée dès que la demande est close.
        static::saving(function (Booking $b) {
            if (! in_array($b->status, ['waiting', 'confirmed'], true)) {
                $b->origin_hash = null;
            }
        });
    }

    /** Hors réservations d'essai marquées une à une (statistiques, disponibilités, finances). */
    public function scopeReal(Builder $q): Builder
    {
        return $q->where($q->qualifyColumn('is_test'), false);
    }

    /** Marque ou démarque une réservation d'essai ; rien n'est supprimé, l'historique garde la trace. */
    public function markTest(bool $test, string $actor): void
    {
        if ((bool) $this->is_test !== $test) {
            // Une facture émise ne mêle jamais lignes réelles et lignes d'essai : la marque ne change plus après l'émission (facture annulée comprise : l'annulation d'un avoir la rouvre).
            if (InvoiceLine::where('booking_id', $this->id)->whereHas('invoice', fn (Builder $q) => $q->issued())->exists()) {
                throw new \LogicException(__('partner.test_invoiced_conflict'));
            }
            // Démarquer une réservation encore active la ferait recompter : refusé si une autre réservation occupe depuis les mêmes ressources.
            if (! $test && ! in_array($this->status, self::INACTIVE_STATUSES, true) && $this->testSlotTaken()) {
                throw new \LogicException(__('partner.test_unmark_conflict'));
            }
            $this->forceFill(['is_test' => $test])->save();
            $this->log($test ? 'test:marked' : 'test:unmarked', $actor);
        }
    }

    private function testSlotTaken(): bool
    {
        foreach ($this->allocations()->where('status', 'active')->get() as $mine) {
            $taken = Allocation::query()->join('bookings', 'bookings.id', '=', 'allocations.booking_id')
                ->where('allocations.resource_id', $mine->resource_id)->where('allocations.status', 'active')
                ->where('allocations.booking_id', '<>', $this->id)
                ->where('allocations.start_at', '<', $mine->end_at)->where('allocations.end_at', '>', $mine->start_at)
                ->whereNotIn('bookings.status', self::INACTIVE_STATUSES)->where('bookings.is_test', false)->exists();
            if ($taken) {
                return true;
            }
        }

        return false;
    }

    /** Le lien de suivi reste valable jusqu'à hl.manage_link_days après la fin de la prestation, sauf révocation. */
    public function manageLinkIsValid(): bool
    {
        if ($this->manage_token_revoked_at !== null) {
            return false;
        }
        $limit = ($this->end_at ?? $this->start_at)?->addDays((int) config('hl.manage_link_days', 30));

        return $limit === null || $limit->isFuture();
    }

    /** Nouveau lien de suivi : l'ancien cesse immédiatement de fonctionner (rotation traçable dans le journal). */
    public function rotateManageToken(?string $actor = 'admin'): string
    {
        $token = Str::random(48);
        $this->update(['manage_token' => $token, 'manage_token_revoked_at' => null]);
        $this->log('manage_link:rotated', $actor);

        return $token;
    }

    public function revokeManageToken(?string $actor = 'admin'): void
    {
        $this->update(['manage_token_revoked_at' => now()]);
        $this->log('manage_link:revoked', $actor);
    }

    public static function newReference(): string
    {
        do {
            $ref = 'HL'.strtoupper(Str::random(6));
        } while (self::where('reference', $ref)->exists());

        return $ref;
    }

    public function spa(): BelongsTo
    {
        return $this->belongsTo(Spa::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(BookingParticipant::class)->orderBy('participant_no');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(Allocation::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(BookingNote::class)->latest();
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(CancellationRequest::class)->latest();
    }

    public function pendingCancellationRequest(): HasOne
    {
        return $this->hasOne(CancellationRequest::class)->where('status', 'pending')->latestOfMany();
    }

    public function decline(): HasOne
    {
        return $this->hasOne(BookingDecline::class)->latestOfMany();
    }

    public function declines(): HasMany
    {
        return $this->hasMany(BookingDecline::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(ClientIncident::class)->latest();
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BookingMessage::class)->oldest();
    }

    public function unreadMessagesFor(string $reader): int
    {
        return $this->messages()->unreadFor($reader)->count();
    }

    /** Le partenaire peut demander l'annulation d'une réservation confirmée et à venir, une seule demande en cours à la fois. */
    public function canRequestCancellation(): bool
    {
        return $this->isConfirmed() && $this->start_at->isFuture() && ! $this->pendingCancellationRequest()->exists();
    }

    /** Règle commune à l'API, Livewire et aux services ; une prestation clôturée n'est jamais annulable. */
    public function canCancel(string $actor = 'client'): bool
    {
        return in_array($actor, ['client', 'admin'], true)
            && in_array($this->status, ['waiting', 'confirmed'], true)
            && $this->start_at !== null
            && $this->start_at->gt(now());
    }

    /**
     * Demande d'annulation partenaire encore ouverte alors que le rendez-vous est passé : la clôture automatique
     * et la commission sont suspendues jusqu'à la décision de HammamLuxury (prestation réalisée ou annulée).
     */
    public function needsArbitration(): bool
    {
        return in_array($this->status, ['confirmed', 'completed'], true)
            && $this->start_at !== null
            && $this->start_at->lte(now())
            && $this->pendingCancellationRequest()->exists();
    }

    /**
     * Le partenaire peut déclarer un no-show entre l'heure du rendez-vous et NO_SHOW_WINDOW_HOURS après la fin prévue ;
     * au-delà, seule l'administration peut corriger.
     */
    public function partnerNoShowWindowOpen(): bool
    {
        return $this->isConfirmed() && $this->start_at->lte(now()) && now()->lte($this->end_at->copy()->addHours(self::NO_SHOW_WINDOW_HOURS));
    }

    /** Le partenaire peut signaler un comportement du client dans la même fenêtre que le no-show : du rendez-vous à la fin + 4 h. */
    public function canReportGuest(): bool
    {
        return in_array($this->status, ['confirmed', 'completed', 'no_show'], true)
            && $this->start_at->lte(now())
            && now()->lte($this->end_at->copy()->addHours(self::NO_SHOW_WINDOW_HOURS));
    }

    public function partnerWindowClosed(): bool
    {
        return now()->gt($this->end_at->copy()->addHours(self::NO_SHOW_WINDOW_HOURS));
    }

    /** Coordonnées (téléphone / WhatsApp) accessibles au partenaire uniquement une fois la réservation confirmée. */
    public function contactVisibleToPartner(): bool
    {
        return in_array($this->status, ['confirmed', 'completed', 'no_show', 'partner_no_show'], true);
    }

    /** Empreinte stable du client (téléphone puis e-mail) pour rapprocher les signalements entre établissements. */
    public function clientKey(): string
    {
        return hash('sha256', mb_strtolower(trim($this->phone ?: $this->email ?: (string) $this->id)));
    }

    /** Montant sur lequel porte la commission (total si non figé). */
    public function commissionableAmount(): float
    {
        return (float) ($this->commissionable_amount ?? $this->total);
    }

    /** Estimation au devis : elle ne constitue ni une dette acquise ni un encaissement. */
    public function netForPartner(): float
    {
        return round((float) $this->total - (float) $this->commission_amount, 2);
    }

    /** Rien n'est dû : non honorée par l'établissement, no-show sans frais, refusée/expirée, ou annulée sans frais. */
    public function nothingDue(): bool
    {
        return $this->status === 'partner_no_show'
            || ($this->status === 'no_show' && ($this->no_show_fee_waived || (float) $this->no_show_fee <= 0))
            || ($this->status === 'cancelled' && ! $this->cancel_fee)
            || in_array($this->status, ['declined', 'expired'], true)
            || $this->payment_status === 'refunded';
    }

    /* ------------------------------------------------------------------ Conditions figées à la réservation */

    public function isNonRefundable(): bool
    {
        return $this->rate_type === 'non_refundable';
    }

    /** null = conditions d'annulation non confirmées : aucun frais d'annulation n'est appliqué. */
    public function cancellationHours(): ?int
    {
        // Conditions figées à la création : une modification ultérieure de l'établissement ne s'applique jamais à cette demande.
        $frozen = is_array($this->quote) && array_key_exists('cancellation_hours', $this->quote);
        $h = $frozen ? $this->cancellation_hours : ($this->cancellation_hours ?? $this->spa?->cancellation_hours);

        return $h === null ? null : (int) $h;
    }

    public function cancellationToConfirm(): bool
    {
        return ! $this->isNonRefundable() && $this->cancellationHours() === null;
    }

    /** Date limite d'annulation gratuite (tarif standard uniquement). */
    public function freeCancellationUntil(): ?CarbonInterface
    {
        return $this->isNonRefundable() || $this->cancellationHours() === null ? null : CancellationPolicy::deadline($this->start_at, $this->cancellationHours());
    }

    /** Une annulation client maintenant est-elle gratuite ? */
    public function freeCancellationOpen(?CarbonInterface $now = null): bool
    {
        $until = $this->freeCancellationUntil();

        return $until !== null && ($now ?? now())->lt($until);
    }

    /** Frais qu'entraînerait une annulation client maintenant (0 ou 100 % du montant) ; toujours 0 avant confirmation. */
    public function cancelFeeNow(?CarbonInterface $now = null): float
    {
        // Tant que l'établissement n'a pas confirmé, la demande s'annule sans frais : les conditions d'annulation
        // (délai, tarif non remboursable) ne s'appliquent qu'aux réservations confirmées.
        if ($this->status === 'waiting') {
            return 0.0;
        }

        return $this->cancellationToConfirm() || $this->freeCancellationOpen($now) ? 0.0 : round((float) $this->total, 2);
    }

    /** Économie réalisée avec le tarif non remboursable. */
    public function nrSaving(): float
    {
        return $this->isNonRefundable() && $this->standard_total !== null ? round((float) $this->standard_total - (float) $this->total, 2) : 0.0;
    }

    /** Libellé du paiement : « à payer sur place » n'a plus de sens quand rien n'est dû ou quand seuls des frais restent dus. */
    public function paymentLabel(): string
    {
        if ($this->payment_status === 'on_site' && $this->nothingDue()) {
            return __('partner.finance_none');
        }
        if ($this->payment_status === 'on_site' && in_array($this->status, ['cancelled', 'no_show'], true)) {
            return __('partner.payment_fee_due');
        }

        return __('partner.payment_statuses')[$this->payment_status] ?? (string) $this->payment_status;
    }

    /**
     * Lignes de la réservation avec les intitulés dans la langue d'affichage en cours.
     * La prestation réservée est figée : les intitulés viennent de ceux enregistrés à la demande, dans chaque langue.
     * Réservation antérieure à cet enregistrement : le catalogue n'est relu que si son intitulé, dans la langue de la
     * réservation, est resté celui enregistré ; sinon l'intitulé enregistré est conservé.
     */
    public function localizedLines(?string $locale = null): array
    {
        $locale = substr($locale ?: app()->getLocale(), 0, 2);
        $own = substr((string) $this->locale, 0, 2);
        $lines = $this->quote['lines'] ?? [];
        if ($lines === [] || $locale === $own) {
            return $lines;
        }
        $treatments = Treatment::whereIn('id', array_column($lines, 'treatment_id'))->get()->keyBy('id');
        $extras = Extra::whereIn('id', array_merge([], ...array_map(fn ($l) => array_column($l['extras'] ?? [], 'id'), $lines)))->get()->keyBy('id');
        $name = function (?array $saved, $model, string $recorded) use ($locale, $own): string {
            if ($saved !== null) {
                return $saved[$locale] ?? $recorded;
            }
            if (! $model || $model->tr('name', $own) !== $recorded) {
                return $recorded;
            }

            return $model->getAttribute('name_'.$locale) ?: $recorded;
        };
        foreach ($lines as &$line) {
            $line['treatment_name'] = $name($line['treatment_names'] ?? null, $treatments->get($line['treatment_id'] ?? null), $line['treatment_name']);
            foreach ($line['extras'] as &$extra) {
                $extra['name'] = $name($extra['names'] ?? null, $extras->get($extra['id'] ?? null), $extra['name']);
            }
            unset($extra);
        }

        return $lines;
    }

    /** Montant acquis par réalisation ou frais d'absence ; distinct d'un paiement déclaré sur place. */
    public function amountDue(): float
    {
        if ($this->nothingDue()) {
            return 0.0;
        }

        return match ($this->status) {
            'completed' => round(max(0.0, (float) $this->total - $this->refundedAmount()), 2),
            'no_show' => round(max(0.0, min((float) $this->total, (float) $this->no_show_fee)), 2),
            'cancelled' => round(max(0.0, min((float) $this->total, (float) $this->cancel_fee)), 2),
            default => 0.0,
        };
    }

    /** Cumul des remboursements partiels déclarés (le client est remboursé par l'établissement, hors plateforme). */
    public function refundRequests(): HasMany
    {
        return $this->hasMany(BookingRefundRequest::class)->orderBy('id');
    }

    /** Somme des demandes de remboursement en attente de validation (sans effet sur la commission). */
    public function pendingRefundRequestAmount(): float
    {
        return round((float) $this->refundRequests()->where('status', 'pending')->sum('amount'), 2);
    }

    public function refundedAmount(): float
    {
        return round((float) $this->refunded_amount, 2);
    }

    /** Reste remboursable d'une prestation réalisée ; 0 si elle ne l'est pas ou déjà remboursée en totalité. */
    public function refundableAmount(): float
    {
        return $this->status === 'completed' && $this->payment_status !== 'refunded'
            ? round(max(0.0, (float) $this->total - $this->refundedAmount()), 2) : 0.0;
    }

    /** Confirmation = prévision ; clôture/frais = dette ; paid/partial = déclaration, pas preuve d'encaissement. */
    public function hasAccruedAmount(): bool
    {
        return $this->amountDue() > 0;
    }

    /** Commission acquise sur la prestation réalisée, au taux figé du devis ; un remboursement intégral l'annule, un remboursement partiel la réduit dans la même proportion. */
    public function commissionDue(): float
    {
        $due = $this->amountDue();
        if ($due <= 0 || (float) $this->total <= 0 || $this->source === 'partner' || $this->is_test) {
            return 0.0;
        }

        // Frais d'annulation tardive ou d'absence : dus à l'établissement seul, sauf règle contraire figée sur la réservation à sa création (jamais relue du réglage courant).
        if ($this->status !== 'completed' && ! ($this->quote['fee_commission'] ?? false)) {
            return 0.0;
        }

        // Un remboursement partiel ou une réduction des frais d'absence réduit la commission dans la même proportion.
        return round((float) $this->commission_amount * $due / (float) $this->total, 2);
    }

    /** Net partenaire effectivement dû. */
    public function netDue(): float
    {
        return round($this->amountDue() - $this->commissionDue(), 2);
    }

    /** Libellé d'état : « demande » avant la confirmation par l'établissement, « réservation » ensuite. */
    public function statusLabel(): string
    {
        if ($this->status === 'cancelled' && ! $this->confirmed_at) {
            return __('ui.status_request_cancelled');
        }

        return __('ui.status')[$this->status] ?? $this->status;
    }

    /** @return array<string, string> Libellés pour un filtre par état (une annulation peut concerner une demande ou une réservation). */
    public static function statusOptions(): array
    {
        return ['cancelled' => __('ui.status_cancelled_any')] + __('ui.status');
    }

    /**
     * Adresse et coordonnées de l'établissement communiquées au client : réservation confirmée ou terminée, ou réservation
     * confirmée puis annulée avec des frais restant dus. Jamais pour une demande en attente, refusée, expirée ou annulée
     * avant confirmation, ni une fois les frais déclarés réglés.
     */
    public function contactVisible(): bool
    {
        return $this->isConfirmed() || $this->status === 'completed'
            || ($this->status === 'cancelled' && $this->confirmed_at !== null && (float) $this->cancel_fee > 0
                && in_array($this->payment_status, ['on_site', 'partial'], true));
    }

    /** @return array{address: ?string, phone: ?string, whatsapp: ?string, email: ?string, website: ?string, lat: ?float, lng: ?float, maps_url: ?string}|null */
    public function venueContact(): ?array
    {
        return $this->contactVisible()
            ? [
                'address' => $this->spa->address, 'phone' => $this->spa->phone, 'whatsapp' => $this->spa->whatsapp, 'email' => $this->spa->email,
                'website' => $this->spa->website, 'lat' => $this->spa->lat, 'lng' => $this->spa->lng,
                'maps_url' => $this->spa->directionsUrl() ?? $this->spa->mapsUrl(),
            ]
            : null;
    }

    /** Fiche du dossier dans l'espace de son gestionnaire (connexion exigée : aucun jeton dans le lien). */
    public function partnerUrl(): string
    {
        return $this->spa->managedByAdmin()
            ? url('/admin/bookings/'.$this->id)
            : url('/partenaire/'.$this->spa->slug.'/bookings/'.$this->id);
    }

    /** Demande tant que l'établissement n'a pas confirmé ; réservation ensuite, même annulée. */
    public function isRequest(): bool
    {
        return $this->confirmed_at === null;
    }

    public function isActive(): bool
    {
        return ! in_array($this->status, self::INACTIVE_STATUSES, true);
    }

    public function isWaiting(): bool
    {
        return $this->status === 'waiting';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    /** Confirmée dès la création (réservation instantanée ou saisie partenaire), sans décision ultérieure de l'établissement. */
    public function instantConfirmed(): bool
    {
        return $this->confirmed_at !== null && ! $this->events()->where('type', 'confirmed')->exists();
    }

    public function customerName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(BookingRefund::class)->orderBy('id');
    }

    public function log(string $type, ?string $actor = null, array $payload = []): BookingEvent
    {
        return $this->events()->create(['type' => $type, 'actor' => $actor, 'payload' => $payload ?: null]);
    }
}
