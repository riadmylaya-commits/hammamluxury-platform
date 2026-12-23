<?php

namespace App\Domain\Booking;

use App\Domain\Billing\CommissionCalculator;
use App\Domain\Phone\PhoneNumber;
use App\Domain\Privacy\ContactMasker;
use App\Events\BookingCreated;
use App\Events\BookingExpired;
use App\Events\BookingStatusChanged;
use App\Events\CancellationArbitrationRequired;
use App\Mail\RefundRequestMail;
use App\Models\ActivityLog;
use App\Models\Allocation;
use App\Models\Block;
use App\Models\Booking;
use App\Models\BookingDecline;
use App\Models\BookingRefund;
use App\Models\BookingRefundRequest;
use App\Models\CancellationRequest;
use App\Models\Spa;
use App\Models\User;
use App\Support\PlatformSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Cycle de vie d'une réservation : intention → validation finale sous verrou → statuts →
 * libération des allocations → expiration des demandes en attente.
 */
class BookingService
{
    public function __construct(
        private CapacityEngine $engine,
        private QuoteBuilder $quotes,
        private IntentService $intents,
        private BookingMutation $mutations,
        private CommissionLedger $ledger,
    ) {}

    /**
     * Étape 1 : devis + contrôle de disponibilité, puis intention signée.
     *
     * @param  array  $req  {treatment|participants, party, extras, date: Y-m-d, time: H:i}
     * @return array{intent: array, quote: array, start_at: string, end_at: string}
     */
    public function prepare(Spa $spa, array $req): array
    {
        $this->assertBookable($spa);
        $quote = $this->quotes->fromRequest($spa, $req);
        if (! $quote['ok']) {
            throw new BookingException('quote', implode(' ', $quote['errors']));
        }
        $start = $this->parseStart($req['date'] ?? '', $req['time'] ?? '');
        if ($start < CarbonImmutable::now()->addMinutes($spa->minLead())->floorMinute()) {
            throw $this->tooSoon($spa, 422);
        }
        $plan = $this->engine->check($spa, $start, $quote['items']);
        if (! $plan['ok']) {
            throw new BookingException('unavailable', implode(' ', $plan['errors']), 409);
        }
        $intent = $this->intents->create([
            'spa_id' => $spa->id,
            'items' => $quote['items'],
            'fingerprint' => $quote['fingerprint'],
            'total' => $quote['total'],
            'duration_min' => $quote['duration_min'],
            'start_at' => $start->format('Y-m-d H:i:s'),
            'locale' => app()->getLocale(),
            'rate' => $quote['rate'],
        ]);

        return ['intent' => $intent, 'quote' => $quote, 'start_at' => $start->toDateTimeString(), 'end_at' => $start->addMinutes($quote['duration_min'])->toDateTimeString()];
    }

    /**
     * Étape 2 : validation finale sous verrou. Le devis est recalculé côté serveur et comparé
     * à l'intention (prix ou durée modifiés entre-temps → refus), puis la capacité est
     * re-planifiée avant insertion atomique de la réservation, des participants et des allocations.
     */
    public function confirmIntent(Spa $spa, string $token, array $customer, ?string $shownDeadline = null): Booking
    {
        // Le plafond porte sur toutes les fiches : un verrou par client empêche deux envois simultanés de le dépasser.
        try {
            return Cache::lock('hl:client-requests:'.sha1($this->clientKey($customer)), 20)
                ->block(5, fn () => $this->confirmIntentLocked($spa, $token, $customer, $shownDeadline));
        } catch (LockTimeoutException) {
            throw BookingException::make('lock', 'busy', [], 409);
        }
    }

    private function confirmIntentLocked(Spa $spa, string $token, array $customer, ?string $shownDeadline): Booking
    {
        return $this->mutations->forSpa($spa, function (Spa $current) use ($token, $customer, $shownDeadline): Booking {
            $intentId = explode('.', $token, 2)[0];
            $existing = Booking::query()->where('intent_id', $intentId)->lockForUpdate()->first();
            if ($existing && $existing->intent_token_hash !== null) {
                if (! hash_equals($existing->intent_token_hash, hash('sha256', $token))) {
                    throw BookingException::make('intent_tampered', 'intent_invalid', [], 403);
                }
                if ((int) $existing->spa_id !== (int) $current->id) {
                    throw BookingException::make('intent_spa', 'intent_invalid', [], 403);
                }
                if (! $existing->intent_expires_at || $existing->intent_expires_at->lte(now())) {
                    throw BookingException::make('intent_expired', 'intent_expired', [], 410);
                }
                if (! $this->sameCustomer($existing, $customer)) {
                    throw BookingException::make('intent_replayed', 'intent_replayed', [], 409);
                }

                return $existing;
            }
            $payload = $this->intents->resolve($token, $current, allowConsumed: true);
            $existing = Booking::query()->where('intent_id', $payload['id'])->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->spa_id !== (int) $current->id || ! $this->sameCustomer($existing, $customer)) {
                    throw BookingException::make('intent_replayed', 'intent_replayed', [], 409);
                }
                // La base est la source de vérité, même si la consommation du cache avait échoué.
                DB::afterCommit(fn () => $this->intents->consume($payload['id'], $existing->id));

                return $existing;
            }
            if (! empty($payload['consumed_booking_id'])) {
                throw BookingException::make('intent_replayed', 'intent_replayed', [], 409);
            }

            $this->assertBookable($current);
            $start = CarbonImmutable::parse($payload['start_at']);
            $this->assertFutureStart($current, $start, enforceLead: true);
            $participants = array_map(fn ($i) => ['participant_no' => $i['participant_no'], 'treatment_id' => $i['treatment'], 'party' => $i['party'], 'extras' => $i['extras']], $payload['items']);
            $quote = $this->quotes->build($current, $participants, $payload['rate'] ?? 'standard');
            if (! $quote['ok']) {
                throw BookingException::make('catalogue_changed', 'catalogue_changed', [], 409);
            }
            if ($quote['fingerprint'] !== $payload['fingerprint'] || (float) $quote['total'] !== (float) $payload['total']) {
                throw BookingException::make('price_changed', 'price_changed', [], 409);
            }

            $status = $current->instantBookingActive() ? 'confirmed' : 'waiting';
            $this->assertClientMayRequest($current, $start, $quote, $customer, $status);
            // L'échéance est calculée une seule fois : celle comparée à l'échéance affichée au client est celle qui est enregistrée.
            $deadline = $this->requestDeadline($current, $start);
            if ($status === 'waiting' && $shownDeadline !== null && $shownDeadline !== '' && $deadline[0]->format('Y-m-d H:i') !== $shownDeadline) {
                throw new BookingException('deadline_changed', $deadline[0]->format('Y-m-d H:i'), 409);
            }
            $booking = $this->insert($current, $start, $quote, $customer, $status, $payload['id'], $payload['locale'] ?? app()->getLocale(), meta: [
                'intent_token_hash' => hash('sha256', $token),
                'intent_expires_at' => CarbonImmutable::createFromTimestamp($payload['expires_at'], config('app.timezone')),
                'origin_hash' => self::originHash($customer['origin'] ?? null),
            ], deadline: $deadline);
            DB::afterCommit(fn () => $this->intents->consume($payload['id'], $booking->id));

            return $booking;
        });
    }

    /**
     * Réservation directe (tests, saisie partenaire) : devis + plan sous verrou.
     *
     * @param  array  $items  [{treatment, party, extras, participant_no}]
     */
    public function book(Spa $spa, CarbonImmutable $start, array $items, array $customer, string $status = 'waiting', string $rate = 'standard', array $meta = [], string $actor = 'client'): Booking
    {
        return $this->mutations->forSpa($spa, function (Spa $current) use ($start, $items, $customer, $status, $rate, $meta, $actor): Booking {
            if (! in_array($status, ['waiting', 'confirmed'], true)) {
                throw BookingException::make('status', 'invalid', [], 422);
            }
            $participants = [];
            foreach (array_values($items) as $i => $item) {
                $participants[] = ['participant_no' => $item['participant_no'] ?? $i + 1, 'treatment' => $item['treatment'], 'party' => $item['party'] ?? 1, 'extras' => $item['extras'] ?? []];
            }
            $quote = $this->quotes->fromRequest($current, ['participants' => $participants, 'rate' => $rate]);
            if (! $quote['ok']) {
                throw new BookingException('quote', implode(' ', $quote['errors']));
            }
            if ($current->isReferenced()) {
                // La vérification avec l'établissement doit tenir avant le rendez-vous : l'échéance de réponse précède toujours le début.
                $this->assertFutureStart($current, $start, enforceLead: true);
            }

            return $this->insert($current, $start, $quote, $customer, $status, meta: $meta, actor: $actor);
        });
    }

    /**
     * Saisie partenaire d'une réservation reçue hors plateforme (téléphone, WhatsApp, réception…) :
     * confirmée d'emblée, même devis, même plan de capacité et même verrou qu'une réservation en ligne,
     * donc elle consomme exactement la même capacité. Pas de délai minimum (le client peut être déjà sur place),
     * mais jamais avant aujourd'hui ni en dehors des horaires d'ouverture.
     *
     * @param  array  $items  [{treatment, party, extras}]
     */
    public function bookOffline(Spa $spa, CarbonImmutable $start, array $items, array $customer, string $channel, ?int $userId = null): Booking
    {
        if (! in_array($channel, Booking::CHANNELS, true)) {
            throw new BookingException('channel', 'channel');
        }
        if ($start < CarbonImmutable::now()->startOfDay()) {
            throw BookingException::make('too_soon', 'past_date');
        }

        return $this->book($spa, $start, $items, $customer, 'confirmed', meta: ['source' => 'partner', 'channel' => $channel, 'created_by_user_id' => $userId], actor: 'partner');
    }

    private function insert(Spa $spa, CarbonImmutable $start, array $quote, array $customer, string $status, ?string $intentId = null, ?string $locale = null, array $meta = [], string $actor = 'client', ?array $deadline = null): Booking
    {
        $plan = $this->engine->plan($spa, $this->needsForQuote($spa, $start, $quote));
        if (! $plan['ok']) {
            throw new BookingException('unavailable', implode(' ', $plan['errors']), 409);
        }
        $offline = ($meta['source'] ?? 'online') === 'partner';
        // Lancement : 0 % figé sur la réservation ; le taux futur du partenaire (commissionPct) reste paramétré, sans effet.
        $pct = $offline || $spa->isReferenced() || config('hl.launch_commission_free') ? 0.0 : $spa->partner->commissionPct();
        $commissionable = $offline ? 0.0 : round((float) ($quote['commissionable'] ?? $quote['total']), 2);

        $deadline ??= $this->requestDeadline($spa, $start);
        $booking = DB::transaction(function () use ($spa, $start, $quote, $customer, $status, $intentId, $locale, $plan, $pct, $commissionable, $meta, $actor, $deadline) {
            $booking = Booking::create($meta + [
                'spa_id' => $spa->id,
                'user_id' => $customer['user_id'] ?? null,
                'status' => $status,
                'start_at' => $start,
                'end_at' => $start->addMinutes($quote['duration_min']),
                'party' => $quote['party'],
                'duration_min' => $quote['duration_min'],
                'total' => $quote['total'],
                'rate_type' => $quote['rate'] ?? 'standard',
                'cancellation_hours' => $quote['cancellation_hours'] ?? $spa->cancellation_hours,
                'standard_total' => $quote['standard_total'] ?? $quote['total'],
                'nr_discount_pct' => $quote['nr_discount_pct'] ?? null,
                'commissionable_amount' => $commissionable,
                'commission_pct' => $pct,
                'commission_amount' => CommissionCalculator::commission($commissionable, $pct),
                'currency' => $quote['currency'],
                'payment_status' => 'on_site',
                'first_name' => $customer['first_name'] ?? '',
                'last_name' => $customer['last_name'] ?? '',
                'email' => $customer['email'] ?? '',
                'phone' => PhoneNumber::normalize($customer['phone'] ?? null) ?? ($customer['phone'] ?? ''),
                'hotel' => $customer['hotel'] ?? null,
                'note' => isset($customer['note']) && $customer['note'] !== '' ? ContactMasker::redact($customer['note']) : null,
                'locale' => $locale ?? app()->getLocale(),
                // Règle de commission sur les frais d'annulation ou d'absence, figée sur la réservation : un changement ultérieur du réglage ne la modifie pas.
                'quote' => $quote + ['fee_commission' => (bool) config('hl.commission_on_fees')],
                'intent_id' => $intentId,
                'expires_at' => $status === 'waiting' ? $deadline[0] : null,
                'last_minute' => $status === 'waiting' && $deadline[1],
                'confirmed_at' => $status === 'confirmed' ? now() : null,
            ]);
            $participantIds = [];
            foreach ($quote['lines'] as $l) {
                $participantIds[$l['participant_no']] = $booking->participants()->create([
                    'spa_id' => $spa->id,
                    'participant_no' => $l['participant_no'],
                    'party' => $l['party'],
                    'treatment_id' => $l['treatment_id'],
                    'treatment_name' => $l['treatment_name'],
                    'extras' => $l['extras'],
                    'duration_min' => $l['duration_min'],
                    'price' => $l['price'],
                ])->id;
            }
            foreach ($plan['allocations'] as $a) {
                $booking->allocations()->create([
                    'spa_id' => $spa->id,
                    'resource_id' => $a['resource_id'],
                    'resource_type_id' => $a['resource_type_id'],
                    'treatment_id' => $a['treatment_id'],
                    'booking_participant_id' => $participantIds[$a['participant_no']] ?? null,
                    'start_at' => $a['start_at'],
                    'end_at' => $a['end_at'],
                    'party' => $a['party'],
                    'status' => 'active',
                ]);
            }
            // Version des conditions générales acceptées par le client ; l'horodatage de l'événement vaut date d'acceptation.
            $booking->log('created', $actor, array_filter(['status' => $status, 'channel' => $meta['channel'] ?? null, 'terms_version' => $actor === 'client' ? config('hl.legal_updated_at') : null,
                // Conditions d'annulation exactes acceptées par le client, figées dans l'historique.
                'conditions' => $actor === 'client' ? [
                    'rate' => $booking->rate_type,
                    'cancellation_hours' => $booking->cancellation_hours,
                    'free_until' => $booking->freeCancellationUntil()?->toDateTimeString(),
                    'fee_pct' => $booking->isNonRefundable() || $booking->cancellation_hours !== null ? 100 : null,
                    'fee_amount' => $booking->isNonRefundable() || $booking->cancellation_hours !== null ? (float) $booking->total : null,
                    'nr_discount_pct' => $booking->nr_discount_pct,
                    'fee_payee' => 'venue',
                    'fee_commission' => (bool) config('hl.commission_on_fees'),
                    'locale' => app()->getLocale(),
                ] : null]));

            return $booking;
        });

        DB::afterCommit(fn () => event(new BookingCreated($booking)));

        return $booking;
    }

    /* ------------------------------------------------------------------ Transitions */

    /** En mode « géré par HammamLuxury », seul l'administrateur décide des demandes. */
    private function assertMayDecide(Booking $booking, string $actor): void
    {
        if ($actor === 'partner' && $booking->spa?->managed_by === 'admin') {
            throw BookingException::make('managed_by_admin', 'managed_by_admin', [], 403);
        }
    }

    /**
     * @param  string|null  $spaCheck  Fiche référencée : attestation obligatoire de la vérification faite auprès de
     *                                 l'établissement (interlocuteur, heure) ; journalisée avec les réservations déjà
     *                                 confirmées sur le même créneau.
     */
    public function accept(Booking $booking, string $actor = 'partner', ?string $note = null, ?string $spaCheck = null): Booking
    {
        $this->assertMayDecide($booking, $actor);
        $spaCheck = trim((string) $spaCheck) !== '' ? trim($spaCheck) : null;

        return $this->mutations->forBooking($booking, function (Booking $current) use ($actor, $note, $spaCheck): Booking {
            if ($current->status === 'expired') {
                throw BookingException::make('waiting_expired', 'waiting_expired', [], 409);
            }
            if (! $current->isWaiting()) {
                throw BookingException::make('status', 'not_waiting', [], 409);
            }
            if ($current->expires_at && $current->expires_at->lte(now())) {
                throw BookingException::make('waiting_expired', 'waiting_expired', [], 409);
            }
            if ($current->spa->isReferenced() && $spaCheck === null) {
                throw BookingException::make('spa_check', 'spa_check_required', [], 422);
            }
            $this->assertFutureStart($current->spa, CarbonImmutable::instance($current->start_at));
            $this->assertAllocationsIntact($current);
            $overlaps = $current->spa->isReferenced() ? $this->confirmedOverlaps($current)->pluck('reference')->all() : [];
            $this->transition($current, 'confirmed', $actor, ['confirmed_at' => now(), 'expires_at' => null, 'partner_note' => $note, 'contact_revealed_at' => now()]);
            $current->log('contact:revealed', 'system', ['fields' => ['phone', 'whatsapp']]);
            if ($spaCheck !== null) {
                $current->log('spa:verified', $actor, ['note' => $spaCheck, 'overlaps' => $overlaps]);
            }

            return $current;
        });
    }

    /** Réservations déjà confirmées du même établissement qui chevauchent celle-ci (fiche référencée : à vérifier avec le spa). */
    /** Autres demandes en attente et réservations confirmées du même établissement dont l'horaire recoupe celui-ci. */
    public function slotOverlaps(Booking $booking): Collection
    {
        return Booking::where('spa_id', $booking->spa_id)
            ->where('id', '!=', $booking->id)
            ->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($q) => $q->where('status', 'waiting')->where('expires_at', '>', now())))
            ->where('start_at', '<', $booking->end_at)
            ->where('end_at', '>', $booking->start_at)
            ->orderBy('start_at')->orderBy('id')
            ->get();
    }

    public function confirmedOverlaps(Booking $booking): Collection
    {
        return Booking::where('spa_id', $booking->spa_id)->where('id', '!=', $booking->id)->where('status', 'confirmed')
            ->where('start_at', '<', $booking->end_at)->where('end_at', '>', $booking->start_at)->orderBy('start_at')->get();
    }

    /**
     * Refus structuré d'une demande : motif obligatoire, explication interne facultative (jamais montrée au client).
     * Avant de libérer le créneau, on note si le moteur avait encore de la place pour cette demande (hors ses propres
     * allocations) : un refus « plus de place » alors que la capacité existait signale un planning non tenu à jour.
     */
    public function decline(Booking $booking, string $actor = 'partner', ?string $reason = null, ?string $note = null, ?int $userId = null): Booking
    {
        $this->assertMayDecide($booking, $actor);
        if (! in_array($reason, BookingDecline::REASONS, true)) {
            throw BookingException::make('decline_reason', 'reason_required', [], 422);
        }
        $note = trim((string) $note) !== '' ? trim($note) : null;
        if ($reason === 'other' && $note === null) {
            throw BookingException::make('decline_reason', 'note_required_other', [], 422);
        }

        return $this->mutations->forBooking($booking, function (Booking $booking) use ($actor, $reason, $note, $userId): Booking {
            $spa = $booking->spa;
            if (! $booking->isWaiting()) {
                throw BookingException::make('status', 'not_waiting', [], 409);
            }
            $items = $booking->quote['items'] ?? [];
            $engineAvailable = null;
            if ($items !== []) {
                $engineAvailable = (bool) ($this->engine->plan($spa, $this->needsForQuote($spa, CarbonImmutable::instance($booking->start_at), $booking->quote), $booking->id)['ok'] ?? false);
            }

            $booking = $this->transition($booking, 'declined', $actor, ['expires_at' => null, 'partner_note' => $note]);
            $decline = $booking->declines()->create([
                'spa_id' => $spa->id,
                'declined_by' => $userId,
                'actor' => $actor,
                'reason' => $reason,
                'note' => $note,
                'start_at' => $booking->start_at,
                'party' => (int) ($booking->party ?: 1),
                'engine_available' => $engineAvailable,
            ]);
            $booking->log('declined:reason', $actor, ['reason' => $reason, 'engine_available' => $engineAvailable, 'decline_id' => $decline->id]);
            if (auth()->check()) {
                ActivityLog::record('booking.declined', $booking, ['reason' => $reason, 'engine_available' => $engineAvailable, 'spa_id' => $spa->id]);
            }

            return $booking;
        });
    }

    /**
     * Annulation. Par le client : gratuite avant la limite figée sur la réservation (tarif standard) ; au-delà, ou en tarif
     * non remboursable, 100 % du montant reste dû et la commission est conservée (même mécanique que le no-show avec frais).
     * Par le partenaire (demande acceptée) ou l'administration : jamais de frais pour le client. Le créneau est toujours libéré.
     */
    public function cancel(Booking $booking, string $actor = 'client'): Booking
    {
        return $this->mutations->forBooking($booking, function (Booking $current) use ($actor): Booking {
            if (! $current->canCancel($actor)) {
                throw BookingException::make('status', 'already_inactive', [], 409);
            }
            $fee = $actor === 'client' ? $current->cancelFeeNow() : 0.0;
            $this->transition($current, 'cancelled', $actor, ['cancelled_at' => now(), 'cancelled_by' => $actor, 'expires_at' => null, 'cancel_fee' => $fee > 0 ? $fee : null]);
            $kind = $fee > 0 ? ($current->isNonRefundable() ? 'cancel:non_refundable' : 'cancel:late_fee') : 'cancel:free';
            $current->log($kind, $actor, array_filter(['fee' => $fee, 'commission' => $fee > 0 ? $current->commissionDue() : 0, 'until' => $current->freeCancellationUntil()?->toDateTimeString()]));
            $current->cancellationRequests()->where('status', 'pending')
                ->update(['status' => 'closed', 'decided_at' => now(), 'decision_note' => 'booking_cancelled:'.$actor]);

            return $current;
        });
    }

    public function complete(Booking $booking, string $actor = 'partner'): Booking
    {
        return $this->mutations->forBooking($booking, function (Booking $current) use ($actor): Booking {
            if (! $current->isConfirmed()) {
                throw BookingException::make('status', 'not_confirmed', [], 409);
            }
            if ($current->end_at->gt(now())) {
                throw BookingException::make('too_soon', 'not_finished', [], 409);
            }

            return $this->transition($current, 'completed', $actor);
        });
    }

    /**
     * Client absent. Le partenaire ne peut déclarer qu'entre l'heure du rendez-vous et NO_SHOW_WINDOW_HOURS après la fin
     * prévue ; l'administration peut corriger à tout moment après le rendez-vous, y compris une réservation déjà terminée.
     * Frais appliqués → le total reste dû et la commission HammamLuxury est conservée ; frais abandonnés → geste commercial, rien de dû.
     */
    public function noShow(Booking $booking, string $actor = 'partner', bool $applyFee = true, ?string $note = null): Booking
    {
        return $this->mutations->forBooking($booking, function (Booking $booking) use ($actor, $applyFee, $note): Booking {
            if ($actor === 'admin') {
                if (! in_array($booking->status, ['confirmed', 'completed'], true) || $booking->start_at->gt(now())) {
                    throw BookingException::make('status', 'no_show_not_allowed', [], 409);
                }
            } elseif (! $booking->partnerNoShowWindowOpen()) {
                throw BookingException::make('status', $booking->isConfirmed() && $booking->start_at->isPast() ? 'no_show_window_closed' : 'no_show_not_allowed', [], 409);
            }

            $fee = $applyFee ? round((float) $booking->total, 2) : 0.0;
            $booking = $this->transition($booking, 'no_show', $actor, [
                'no_show_fee' => $fee,
                'no_show_fee_waived' => ! $applyFee,
                'no_show_at' => now(),
            ]);
            $booking->log($applyFee ? 'no_show:fee_applied' : 'no_show:fee_waived', $actor, array_filter(['fee' => $fee, 'commission' => $applyFee ? $booking->commissionDue() : 0, 'note' => $note]));
            ActivityLog::record($applyFee ? 'booking.no_show_fee_applied' : 'booking.no_show_fee_waived', $booking, array_filter(['ref' => $booking->reference, 'fee' => $fee, 'note' => $note]), $actor);

            return $booking;
        });
    }

    /** Réservation non honorée par l'établissement : incident sérieux, aucune commission, enregistré par l'administration seulement. */
    public function partnerNoShow(Booking $booking, string $actor = 'admin', ?string $note = null): Booking
    {
        return $this->mutations->forBooking($booking, function (Booking $booking) use ($actor, $note): Booking {
            if ($actor !== 'admin') {
                throw BookingException::make('actor', 'admin_only', [], 403);
            }
            if (! in_array($booking->status, ['confirmed', 'completed'], true) || $booking->start_at->gt(now())) {
                throw BookingException::make('status', 'no_show_not_allowed', [], 409);
            }

            $booking = $this->transition($booking, 'partner_no_show', $actor, ['no_show_at' => now()]);
            $booking->cancellationRequests()->where('status', 'pending')
                ->update(['status' => 'closed', 'decided_at' => now(), 'decision_note' => 'partner_no_show']);
            ActivityLog::record('booking.partner_no_show', $booking, array_filter(['ref' => $booking->reference, 'note' => $note]), $actor);

            return $booking;
        });
    }

    /**
     * Déplace une réservation confirmée vers un nouveau créneau (même formule, même prix) : re-planification sous verrou
     * en excluant ses propres allocations, puis remplacement atomique des allocations.
     */
    public function reschedule(Booking $booking, CarbonImmutable $start, string $actor = 'admin'): Booking
    {
        return $this->mutations->forBooking($booking, function (Booking $booking) use ($start, $actor): Booking {
            if (! $booking->isConfirmed()) {
                throw BookingException::make('status', 'not_confirmed', [], 409);
            }
            $spa = $booking->spa;
            $this->assertFutureStart($spa, $start, enforceLead: true);
            $quote = $booking->quote ?? [];
            if (empty($quote['items'])) {
                throw BookingException::make('quote', 'quote_missing', [], 409);
            }
            $this->assertAllocationsIntact($booking);
            if ($booking->start_at->equalTo($start)) {
                return $booking;
            }
            $plan = $this->engine->plan($spa, $this->needsForQuote($spa, $start, $quote), $booking->id);
            if (! $plan['ok']) {
                throw new BookingException('unavailable', implode(' ', $plan['errors']), 409);
            }
            $old = $booking->start_at;

            $this->release($booking);
            $participantIds = $booking->participants()->pluck('id', 'participant_no')->all();
            foreach ($plan['allocations'] as $a) {
                $booking->allocations()->create([
                    'spa_id' => $spa->id,
                    'resource_id' => $a['resource_id'],
                    'resource_type_id' => $a['resource_type_id'],
                    'treatment_id' => $a['treatment_id'],
                    'booking_participant_id' => $participantIds[$a['participant_no']] ?? null,
                    'start_at' => $a['start_at'],
                    'end_at' => $a['end_at'],
                    'party' => $a['party'],
                    'status' => 'active',
                ]);
            }
            $booking->update(['start_at' => $start, 'end_at' => $start->addMinutes($booking->duration_min)]);
            $booking->log('rescheduled', $actor, ['from' => $old->toDateTimeString(), 'to' => $start->toDateTimeString()]);
            ActivityLog::record('booking.rescheduled', $booking, ['ref' => $booking->reference, 'from' => $old->toDateTimeString(), 'to' => $start->toDateTimeString()], $actor);

            return $booking->refresh();
        });
    }

    /** Passe en « terminée » les réservations confirmées dont l'heure de fin est dépassée (sans action du partenaire). */
    public function completePast(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $done = [];
        $cutoff = $now->subMinutes((int) config('hl.auto_complete_after_min', 240));
        $due = Booking::where('status', 'confirmed')->where('end_at', '<', $cutoff)->get();
        foreach ($due as $booking) {
            $changed = $this->mutations->forBooking($booking, function (Booking $current) use ($cutoff): bool {
                if (! $current->isConfirmed() || ! $current->end_at->lt($cutoff)) {
                    return false;
                }
                $pending = $current->pendingCancellationRequest()->lockForUpdate()->first();
                if ($pending) {
                    $this->escalateToArbitration($current, $pending);

                    return false;
                }
                $this->transition($current, 'completed', 'system');

                return true;
            });
            if ($changed) {
                $done[] = $booking->id;
            }
        }

        return $done;
    }

    /**
     * Rendez-vous passé avec une demande d'annulation partenaire ouverte : ni clôture ni commission automatiques ;
     * la réservation est signalée « à arbitrer » et HammamLuxury est alerté une seule fois.
     */
    private function escalateToArbitration(Booking $booking, CancellationRequest $request): void
    {
        if ($booking->arbitration_required_at !== null) {
            return;
        }
        $booking->update(['arbitration_required_at' => now()]);
        $request->update(['escalated_at' => now()]);
        $booking->log('arbitration:required', 'system', ['request' => $request->id]);
        $request->setRelation('booking', $booking);
        DB::afterCommit(fn () => event(new CancellationArbitrationRequired($request)));
    }

    /**
     * Décision HammamLuxury après la date du rendez-vous (arbitrage) : `cancelled` = la prestation n'a pas eu lieu,
     * aucune commission (contre-écriture si une commission avait déjà été enregistrée) ; `completed` = prestation réalisée.
     */
    public function arbitrate(Booking $booking, string $outcome): Booking
    {
        if (! in_array($outcome, ['cancelled', 'completed'], true)) {
            throw BookingException::make('outcome', 'invalid', [], 422);
        }

        return $this->mutations->forBooking($booking, function (Booking $current) use ($outcome): Booking {
            if (! $current->needsArbitration()) {
                throw BookingException::make('status', 'arbitration_not_needed', [], 409);
            }
            if ($outcome === 'cancelled') {
                $this->transition($current, 'cancelled', 'admin', ['cancelled_at' => now(), 'cancelled_by' => 'admin', 'cancel_fee' => null, 'arbitration_required_at' => null]);
                $current->log('cancel:arbitration', 'admin');
            } elseif ($current->isConfirmed()) {
                $this->transition($current, 'completed', 'admin', ['arbitration_required_at' => null]);
            } else {
                $current->update(['arbitration_required_at' => null]);
                $this->ledger->sync($current, 'admin');
            }

            return $current;
        });
    }

    public function setPaymentStatus(Booking $booking, string $actor, string $status): Booking
    {
        if (! in_array($status, Booking::PAYMENT_STATUSES, true)) {
            throw BookingException::make('payment', 'invalid_payment_status');
        }

        return $this->mutations->forBooking($booking, function (Booking $current) use ($actor, $status): Booking {
            if (! in_array($actor, ['partner', 'admin'], true)) {
                throw BookingException::make('actor', 'invalid', [], 403);
            }
            if ($current->payment_status === $status) {
                return $current;
            }
            $old = $current->payment_status;
            // Un remboursement intégral réduit la commission à zéro : le partenaire passe par une demande, l'administration décide.
            if ($actor !== 'admin' && ($status === 'refunded' || $old === 'refunded')) {
                throw BookingException::make('payment', 'refund_admin_only', [], 403);
            }
            if ($old === 'refunded' && $current->refundedAmount() > 0 && $current->refundedAmount() >= round((float) $current->total, 2)) {
                throw BookingException::make('refund', 'refund_total_reached');
            }
            $current->update(['payment_status' => $status]);
            $current->log('payment:'.$status, $actor, ['from' => $old]);
            $this->ledger->sync($current, $actor);

            return $current;
        });
    }

    /**
     * Remboursement partiel déclaré : l'établissement rembourse le client hors plateforme, HammamLuxury n'encaisse ni ne rembourse rien.
     * La base de commission devient total − cumul remboursé ; l'écriture corrective est ajoutée au grand livre (avoir si déjà facturée).
     * $token identifie la saisie : la rejouer ne crée pas de second remboursement.
     */
    public function recordPartialRefund(Booking $booking, string $actor, float|int|string $amount, string $reason, string $token, ?int $userId = null, bool $confirmDuplicate = false): BookingRefund
    {
        $cents = $this->refundCents($amount);
        $reason = trim($reason);
        if ($reason === '' || trim($token) === '') {
            throw BookingException::make('refund', 'refund_reason_required');
        }

        return $this->mutations->forBooking($booking, function (Booking $current) use ($actor, $cents, $reason, $token, $userId, $confirmDuplicate): BookingRefund {
            // Le partenaire ne réduit jamais sa commission lui-même : il dépose une demande (requestRefund) que l'administration décide.
            if ($actor !== 'admin') {
                throw BookingException::make('actor', 'admin_only', [], 403);
            }

            return $this->applyRefund($current, $actor, $cents, $reason, 'refund:booking:'.$current->id.':'.hash('sha256', $token), $userId, $confirmDuplicate);
        });
    }

    private function refundCents(float|int|string $amount): int
    {
        $amount = str_replace([' ', "\u{202F}", "\u{A0}", ','], ['', '', '', '.'], trim((string) $amount));
        if (preg_match('/^\d{1,8}(\.\d{1,2})?$/', $amount) !== 1 || ($cents = (int) round((float) $amount * 100)) < 1) {
            throw BookingException::make('refund', 'refund_invalid_amount');
        }

        return $cents;
    }

    /** À appeler sous le verrou de la réservation. */
    private function applyRefund(Booking $current, string $actor, int $cents, string $reason, string $key, ?int $userId, bool $confirmDuplicate): BookingRefund
    {
        if ($existing = BookingRefund::where('idempotency_key', $key)->first()) {
            return $existing;
        }
        if ($current->status !== 'completed' || $current->payment_status === 'refunded') {
            throw BookingException::make('refund', 'refund_not_allowed');
        }
        $totalCents = (int) round((float) $current->total * 100);
        $refundedCents = (int) round($current->refundedAmount() * 100);
        if ($cents > $totalCents - $refundedCents) {
            throw BookingException::make('refund', 'refund_exceeds', ['max' => number_format(($totalCents - $refundedCents) / 100, 2, ',', "\u{00A0}").' '.$current->currency]);
        }
        $twin = BookingRefund::where('booking_id', $current->id)->where('amount', $cents / 100)->whereNull('reverses_id')->whereDoesntHave('reversal')->exists();
        if ($twin && ! $confirmDuplicate) {
            throw BookingException::make('refund', 'refund_duplicate');
        }

        $refund = BookingRefund::create(['booking_id' => $current->id, 'amount' => $cents / 100, 'currency' => $current->currency,
            'reason' => mb_substr($reason, 0, 500), 'actor' => $actor, 'user_id' => $userId, 'idempotency_key' => $key]);
        $full = $refundedCents + $cents === $totalCents;
        $old = $current->payment_status;
        $current->update(['refunded_amount' => ($refundedCents + $cents) / 100] + ($full ? ['payment_status' => 'refunded'] : []));
        $current->log('refund:partial', $actor, ['refund' => $refund->id, 'amount' => $cents / 100, 'refunded_total' => ($refundedCents + $cents) / 100]);
        if ($full) {
            $current->log('payment:refunded', $actor, ['from' => $old, 'refund' => $refund->id]);
        }
        ActivityLog::record('booking.partial_refund', $current, ['ref' => $current->reference, 'amount' => $cents / 100, 'refunded_total' => ($refundedCents + $cents) / 100, 'reason' => $refund->reason], $actor);
        $this->ledger->sync($current, $actor);

        return $refund;
    }

    /**
     * Demande de remboursement (partiel ou intégral) déposée par le partenaire, avec justificatif : elle reste « en attente de validation »
     * et ne change ni la réservation ni la commission. Les demandes en attente comptent dans le plafond : leur somme ne dépasse jamais le reste remboursable.
     */
    public function requestRefund(Booking $booking, User $requester, float|int|string $amount, string $reason, ?string $evidencePath, string $token, bool $confirmDuplicate = false): BookingRefundRequest
    {
        $cents = $this->refundCents($amount);
        $reason = trim($reason);
        if ($reason === '' || trim($token) === '') {
            throw BookingException::make('refund', 'refund_reason_required');
        }
        if (! BookingRefundRequest::validEvidencePath($evidencePath)) {
            throw BookingException::make('refund', 'refund_evidence_required');
        }

        return $this->mutations->forBooking($booking, function (Booking $current) use ($requester, $cents, $reason, $evidencePath, $token, $confirmDuplicate): BookingRefundRequest {
            $key = 'refund-request:booking:'.$current->id.':'.hash('sha256', $token);
            if ($existing = BookingRefundRequest::where('idempotency_key', $key)->first()) {
                return $existing;
            }
            if ($current->refundableAmount() <= 0) {
                throw BookingException::make('refund', 'refund_not_allowed');
            }
            $pendingCents = (int) round((float) BookingRefundRequest::where('booking_id', $current->id)->where('status', 'pending')->sum('amount') * 100);
            $maxCents = (int) round($current->refundableAmount() * 100) - $pendingCents;
            if ($cents > $maxCents) {
                throw BookingException::make('refund', $pendingCents > 0 ? 'refund_exceeds_pending' : 'refund_exceeds', ['max' => number_format(max(0, $maxCents) / 100, 2, ',', "\u{00A0}").' '.$current->currency]);
            }
            $twin = BookingRefundRequest::where('booking_id', $current->id)->where('status', 'pending')->where('amount', $cents / 100)->exists()
                || BookingRefund::where('booking_id', $current->id)->where('amount', $cents / 100)->whereNull('reverses_id')->whereDoesntHave('reversal')->exists();
            if ($twin && ! $confirmDuplicate) {
                throw BookingException::make('refund', 'refund_duplicate');
            }
            $request = BookingRefundRequest::create(['booking_id' => $current->id, 'spa_id' => $current->spa_id, 'requested_by' => $requester->id,
                'amount' => $cents / 100, 'currency' => $current->currency, 'reason' => mb_substr($reason, 0, 500), 'evidence_path' => $evidencePath,
                'status' => 'pending', 'idempotency_key' => $key]);
            $current->log('refund:requested', 'partner', ['request' => $request->id, 'amount' => $cents / 100]);
            ActivityLog::record('booking.refund_requested', $current, ['ref' => $current->reference, 'amount' => $cents / 100, 'reason' => $request->reason], 'partner');
            $request->setRelation('booking', $current);
            DB::afterCommit(function () use ($request) {
                foreach (User::where('role', 'admin')->get() as $admin) {
                    Mail::to($admin->email)->queue((new RefundRequestMail($request, 'requested'))->locale($admin->locale ?: 'fr'));
                }
            });

            return $request;
        });
    }

    /**
     * Décision de l'administration. Acceptée : le remboursement est enregistré et la commission recalculée (avoir si la facture est émise).
     * Refusée : rien ne change. Le partenaire est notifié dans les deux cas ; une demande décidée ne se redécide pas.
     */
    public function decideRefundRequest(BookingRefundRequest $request, User $admin, string $decision, ?string $note = null): BookingRefundRequest
    {
        $note = trim((string) $note);
        if ($admin->role !== 'admin') {
            throw BookingException::make('actor', 'admin_only', [], 403);
        }
        if (! in_array($decision, ['accepted', 'refused'], true) || ($decision === 'refused' && $note === '')) {
            throw BookingException::make('refund', $decision === 'refused' ? 'refund_refusal_reason_required' : 'invalid', [], 422);
        }

        return $this->mutations->forBooking($request->booking, function (Booking $current) use ($request, $admin, $decision, $note): BookingRefundRequest {
            $locked = BookingRefundRequest::whereKey($request->id)->where('booking_id', $current->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPending()) {
                if ($locked->status === $decision) {
                    return $locked;
                }
                throw BookingException::make('refund', 'refund_request_already_decided', [], 409);
            }
            // Même montant déjà saisi directement par l'administration depuis la demande : accepter le compterait deux fois.
            if ($decision === 'accepted' && BookingRefund::where('booking_id', $current->id)->where('amount', $locked->amount)->where('created_at', '>=', $locked->created_at)
                ->whereNull('reverses_id')->whereDoesntHave('reversal')->whereNotIn('id', BookingRefundRequest::whereNotNull('refund_id')->select('refund_id'))->exists()) {
                throw BookingException::make('refund', 'refund_already_recorded');
            }
            $refund = $decision === 'accepted'
                ? $this->applyRefund($current, 'admin', (int) round($locked->amount * 100), $locked->reason, 'refund:request:'.$locked->id, $admin->id, true)
                : null;
            $locked->update(['status' => $decision, 'decided_by' => $admin->id, 'decided_at' => now(), 'decision_note' => $note !== '' ? mb_substr($note, 0, 1000) : null, 'refund_id' => $refund?->id]);
            $current->log('refund:request_'.$decision, 'admin', ['request' => $locked->id, 'amount' => $locked->amount]);
            ActivityLog::record('booking.refund_request_'.$decision, $current, array_filter(['ref' => $current->reference, 'amount' => $locked->amount, 'note' => $locked->decision_note]), 'admin');
            $locked->setRelation('booking', $current);
            DB::afterCommit(function () use ($locked, $decision) {
                // Titulaire actuel de l'établissement : après un transfert, l'ancien demandeur ne reçoit plus rien.
                $user = $locked->booking->spa->partner?->user;
                if ($user?->email) {
                    Mail::to($user->email)->queue((new RefundRequestMail($locked, $decision))->locale($user->locale ?: 'fr'));
                }
            });

            return $locked;
        });
    }

    /** Annule une saisie erronée par une ligne négative liée (Admin) : la saisie d'origine reste dans l'historique. */
    public function reversePartialRefund(BookingRefund $refund, string $actor, string $reason, ?int $userId = null): BookingRefund
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw BookingException::make('refund', 'refund_reason_required');
        }

        return $this->mutations->forBooking($refund->booking, function (Booking $current) use ($refund, $actor, $reason, $userId): BookingRefund {
            if ($actor !== 'admin') {
                throw BookingException::make('actor', 'invalid', [], 403);
            }
            $locked = BookingRefund::whereKey($refund->id)->where('booking_id', $current->id)->lockForUpdate()->firstOrFail();
            if ($existing = BookingRefund::where('reverses_id', $locked->id)->first()) {
                return $existing;
            }
            // « Remboursé » atteint par cumul des saisies : l'annulation d'une saisie rétablit « Payé ». Déclaré directement : le statut se modifie d'abord.
            $byRefunds = $current->payment_status === 'refunded' && $current->refundedAmount() > 0 && $current->refundedAmount() >= round((float) $current->total, 2);
            if ($locked->isReversal() || ($current->payment_status === 'refunded' && ! $byRefunds)) {
                throw BookingException::make('refund', $locked->isReversal() ? 'refund_not_allowed' : 'refund_reverse_refunded');
            }
            $cents = (int) round($locked->amount * 100);
            $remaining = max(0, (int) round($current->refundedAmount() * 100) - $cents);
            $reversal = BookingRefund::create(['booking_id' => $current->id, 'amount' => -$cents / 100, 'currency' => $current->currency,
                'reason' => mb_substr($reason, 0, 500), 'actor' => $actor, 'user_id' => $userId, 'reverses_id' => $locked->id,
                'idempotency_key' => 'refund:reverse:'.$locked->id]);
            $current->update(['refunded_amount' => $remaining / 100] + ($byRefunds ? ['payment_status' => 'paid'] : []));
            if ($byRefunds) {
                $current->log('payment:paid', $actor, ['from' => 'refunded', 'refund' => $locked->id]);
            }
            $current->log('refund:reversed', $actor, ['refund' => $locked->id, 'amount' => $cents / 100, 'refunded_total' => $remaining / 100]);
            ActivityLog::record('booking.partial_refund_reversed', $current, ['ref' => $current->reference, 'amount' => $cents / 100, 'refunded_total' => $remaining / 100, 'reason' => $reversal->reason], $actor);
            $this->ledger->sync($current, $actor);

            return $reversal;
        });
    }

    private function transition(Booking $booking, string $status, string $actor, array $extra = []): Booking
    {
        $old = $booking->status;
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Booking transitions require BookingMutation.');
        }
        $allowed = match ($status) {
            'confirmed', 'declined', 'expired' => ['waiting'],
            'cancelled' => $actor === 'admin' && $booking->needsArbitration() ? ['waiting', 'confirmed', 'completed'] : ['waiting', 'confirmed'],
            'completed' => ['confirmed'],
            'no_show', 'partner_no_show' => ['confirmed', 'completed'],
            default => [],
        };
        if (! in_array($old, $allowed, true)) {
            throw BookingException::make('status', 'invalid_transition', [], 409);
        }
        $booking->fill(['status' => $status] + $extra)->save();
        if (in_array($status, Booking::INACTIVE_STATUSES, true)) {
            $this->release($booking);
        }
        $this->ledger->sync($booking, $actor);
        $booking->log($status, $actor, ['from' => $old]);
        $eventBooking = clone $booking;
        DB::afterCommit(fn () => event(new BookingStatusChanged($eventBooking, $old)));

        return $booking;
    }

    /** Libère les allocations d'une réservation (idempotent). */
    private function release(Booking $booking): int
    {
        return Allocation::where('booking_id', $booking->id)->where('status', 'active')->update(['status' => 'released', 'updated_at' => now()]);
    }

    /* ------------------------------------------------------------------ Expiration */

    /**
     * Échéance d'une demande reçue à $from : le délai ne court que lorsque le service HammamLuxury (config hl.admin_hours)
     * et l'établissement sont ouverts en même temps. Rien n'expire la nuit, un jour de fermeture ni avant l'ouverture.
     */
    public function waitingDeadline(?CarbonImmutable $from = null, ?Spa $spa = null, ?int $minutes = null): CarbonImmutable
    {
        $hours = $spa?->waitingTtlHours() ?? (float) config('hl.waiting_ttl_hours');
        $from ??= CarbonImmutable::now();
        $minutes ??= (int) round(60 * $hours);
        $t = $from;
        foreach (self::responseWindows($from, $spa) as [$start, $end]) {
            if ($minutes <= 0) {
                break;
            }
            if ($end <= $t) {
                continue;
            }
            $t = max($t, $start);
            // Carbon renvoie une durée fractionnaire : arrondir au supérieur, sinon la dernière minute avant la fermeture donne 0.
            $use = min(max(1, (int) ceil($t->diffInMinutes($end, false))), $minutes);
            $t = $t->addMinutes($use);
            $minutes -= $use;
        }

        // Aucune plage commune suffisante sur l'horizon : pas d'échéance valable, donc aucun créneau proposable avant cette date.
        return $minutes > 0 ? self::noResponseBefore($from) : $t;
    }

    /** Premier instant, à partir de $at, où le délai de réponse court : $at lui-même pendant les horaires communs, sinon la prochaine ouverture commune. */
    public static function responseOpensAt(?CarbonImmutable $at = null, ?Spa $spa = null): CarbonImmutable
    {
        $at ??= CarbonImmutable::now();
        foreach (self::responseWindows($at, $spa) as [$start, $end]) {
            if ($end > $at) {
                return max($at, $start);
            }
        }

        return self::noResponseBefore($at);
    }

    /** Nombre de jours examinés pour trouver des horaires communs ; au-delà, aucune échéance n'est calculable. */
    public const RESPONSE_HORIZON_DAYS = 366;

    /** Valeur renvoyée quand aucune plage commune ne permet de répondre sur tout l'horizon : il n'existe pas d'échéance. */
    public static function noResponseBefore(CarbonImmutable $from): CarbonImmutable
    {
        // Date hors de toute réservation possible : aucun rendez-vous, même lointain, ne peut être proposé ni accepté.
        return $from->startOfDay()->setDate(9999, 12, 31);
    }

    /** Vrai lorsque le délai de réponse ne court pas à cet instant : service HammamLuxury fermé, ou établissement fermé. */
    public static function outsideServiceHours(?CarbonImmutable $at = null, ?Spa $spa = null): bool
    {
        $at ??= CarbonImmutable::now();

        return self::responseOpensAt($at, $spa) > $at;
    }

    /**
     * Plages successives pendant lesquelles le délai de réponse court, à partir de $from : heures de service HammamLuxury,
     * réduites aux horaires d'ouverture de l'établissement et privées de ses fermetures exceptionnelles (blocages de tout l'établissement).
     * Sans horaires enregistrés pour l'établissement, seules les heures de service comptent. Avec des horaires, aucune exception :
     * tant que l'établissement est fermé, rien ne court (la suite s'arrête à l'horizon RESPONSE_HORIZON_DAYS).
     *
     * @return iterable<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private static function responseWindows(CarbonImmutable $from, ?Spa $spa): iterable
    {
        [$open, $close] = config('hl.admin_hours');
        $followSpa = $spa && config('hl.response_follows_spa_hours', true) && $spa->hours->isNotEmpty();
        $horizon = self::RESPONSE_HORIZON_DAYS;
        $closures = $followSpa
            ? Block::where('spa_id', $spa->id)->where('scope', 'spa')->where('end_at', '>', $from)->where('start_at', '<', $from->addDays($horizon + 1))
                ->orderBy('start_at')->get(['start_at', 'end_at'])->map(fn ($b) => [$b->start_at->toImmutable(), $b->end_at->toImmutable()])->all()
            : [];
        $at = fn (CarbonImmutable $day, int $min) => $day->addDays(intdiv($min, 1440))->setTime(intdiv($min % 1440, 60), $min % 60);

        // $pass = 1 : heures de service seules (aucun horaire d'établissement à croiser), sans limite de jours.
        foreach ([$followSpa ? 0 : 1] as $pass) {
            for ($d = 0; $d <= ($pass ? PHP_INT_MAX : $horizon); $d++) {
                $day = $from->startOfDay()->addDays($d);
                $service = [$day->setTime($open, 0), $close >= 24 ? $day->addDay() : $day->setTime($close, 0)];
                if ($pass) {
                    yield $service;

                    continue;
                }
                // Horaires du jour, et fin de ceux de la veille quand l'établissement ferme après minuit (weekday : 0 = lundi).
                $ranges = [];
                foreach ([$day->subDay(), $day] as $base) {
                    foreach ($spa->openingRanges($base->dayOfWeekIso - 1) as [$o, $c]) {
                        $ranges[] = [max($service[0], $at($base, $o)), min($service[1], $at($base, $c))];
                    }
                }
                foreach ($closures as [$bs, $be]) {
                    $cut = [];
                    foreach ($ranges as [$s, $e]) {
                        $cut[] = [$s, min($e, $bs)];
                        $cut[] = [max($s, $be), $e];
                    }
                    // Les fragments vides sont écartés à chaque fermeture : la liste ne grossit pas avec le nombre de fermetures.
                    $ranges = array_filter($cut, fn ($r) => $r[0] < $r[1]);
                }
                $ranges = array_filter($ranges, fn ($r) => $r[0] < $r[1]);
                usort($ranges, fn ($a, $b) => $a[0] <=> $b[0]);
                yield from $ranges;
            }
        }
    }

    /** Échéance « dernière minute » d'une demande reçue à $now, ou null si l'établissement n'y a pas droit à cet instant. */
    public function lastMinuteDeadline(Spa $spa, ?CarbonImmutable $now = null): ?CarbonImmutable
    {
        if (! $spa->acceptsLastMinute()) {
            return null;
        }
        $now ??= CarbonImmutable::now();
        $deadline = $this->waitingDeadline($now, $spa, (int) config('hl.last_minute.response_minutes'));
        // Réglage strict : la demande doit arriver pendant les heures de service et recevoir sa réponse le jour même.
        if (! config('hl.last_minute.night_requests')
            && (self::outsideServiceHours($now, $spa) || ! $deadline->isSameDay($now))) {
            return null;
        }

        return $deadline;
    }

    /** Premier début de soin acceptable pour une demande reçue à $now (réponse de l'établissement + marge). */
    public function earliestRequestStart(Spa $spa, ?CarbonImmutable $now = null): CarbonImmutable
    {
        // À la minute, comme le contrôle du délai minimal : sinon un créneau accepté de justesse perdrait son échéance raccourcie.
        $now = ($now ?? CarbonImmutable::now())->floorMinute();
        $earliest = $this->waitingDeadline($now, $spa)->addMinutes((int) config('hl.referenced_lead_margin_minutes'));
        $fast = $this->lastMinuteDeadline($spa, $now)?->addMinutes((int) config('hl.last_minute.margin_minutes'));

        return $fast && $fast < $earliest ? $fast : $earliest;
    }

    /**
     * Échéance de réponse d'une demande pour un soin débutant à $start : délai normal si le créneau le permet,
     * sinon délai « dernière minute » (jamais de confirmation automatique : sans réponse, la demande expire).
     *
     * @return array{0: CarbonImmutable, 1: bool} [échéance, dernière minute ?]
     */
    public function requestDeadline(Spa $spa, CarbonImmutable $start, ?CarbonImmutable $now = null): array
    {
        // À la minute, comme le contrôle du délai minimal : sinon un créneau accepté de justesse perdrait son échéance raccourcie.
        $now = ($now ?? CarbonImmutable::now())->floorMinute();
        $normal = $this->waitingDeadline($now, $spa);
        if ($normal->addMinutes((int) config('hl.referenced_lead_margin_minutes')) <= $start) {
            return [$normal, false];
        }
        $fast = $this->lastMinuteDeadline($spa, $now);
        if ($fast && $fast->addMinutes((int) config('hl.last_minute.margin_minutes')) <= $start) {
            return [$fast, true];
        }

        // Saisie hors parcours public (administration, import) : jamais en attente après le début du soin.
        return [min($normal, $start), false];
    }

    /**
     * Expire les demandes en attente dont l'échéance est dépassée. Idempotent : une réservation
     * déjà expirée n'est jamais retraitée ni renotifiée.
     *
     * @return int[] identifiants expirés lors de ce passage
     */
    public function expireWaiting(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $expired = [];
        $due = Booking::where('status', 'waiting')->where(function ($query) use ($now) {
            $query->where('expires_at', '<=', $now)->orWhere('start_at', '<=', $now);
        })->get();
        foreach ($due as $booking) {
            $changed = $this->mutations->forBooking($booking, function (Booking $current) use ($now): bool {
                if (! $current->isWaiting() || ((! $current->expires_at || $current->expires_at->gt($now)) && $current->start_at->gt($now))) {
                    return false;
                }
                $this->transition($current, 'expired', 'system', ['expiration_notified_at' => $now]);
                $eventBooking = clone $current;
                DB::afterCommit(fn () => event(new BookingExpired($eventBooking)));

                return true;
            });
            if ($changed) {
                $expired[] = $booking->id;
            }
        }

        return $expired;
    }

    /* ------------------------------------------------------------------ Divers */

    private function assertFutureStart(Spa $spa, CarbonImmutable $start, bool $enforceLead = false): void
    {
        $now = CarbonImmutable::now();
        if ($start <= $now) {
            throw BookingException::make('too_soon', 'start_passed', [], 409);
        }
        if ($enforceLead && $start < $now->addMinutes($spa->minLead())->floorMinute()) {
            throw $this->tooSoon($spa, 409);
        }
    }

    /** Sans aucune heure commune de réponse, le délai minimal n'a pas de valeur réelle : le créneau est indisponible, sans durée annoncée. */
    private function tooSoon(Spa $spa, int $status): BookingException
    {
        $lead = $spa->minLead();

        return $lead > self::RESPONSE_HORIZON_DAYS * 1440
            ? new BookingException('unavailable', __('booking.no_common_hours'), 409)
            : BookingException::make('too_soon', 'too_soon', ['minutes' => $lead], $status);
    }

    /** Les besoins figés évitent qu'un changement de catalogue raccourcisse une prestation vendue. */
    private function needsForQuote(Spa $spa, CarbonImmutable $start, array $quote): array
    {
        if (! empty($quote['capacity_needs'])) {
            return array_map(function (array $need) use ($start): array {
                $need['start'] = $start->addMinutes((int) $need['start_offset_min']);
                $need['end'] = $start->addMinutes((int) $need['end_offset_min']);

                return $need;
            }, $quote['capacity_needs']);
        }

        // Anciennes réservations : refus explicite si leur détail n'est plus reconstructible.
        if (empty($quote['items'])) {
            throw BookingException::make('quote', 'quote_missing', [], 409);
        }
        try {
            $needs = $this->engine->expandNeeds($spa, $start, $quote['items']);
        } catch (BookingException) {
            throw BookingException::make('quote', 'quote_missing', [], 409);
        }
        $end = $needs ? max(array_column($needs, 'end')) : $start;
        if ((int) $start->diffInMinutes($end) !== (int) $quote['duration_min']) {
            throw BookingException::make('quote', 'quote_missing', [], 409);
        }

        return $needs;
    }

    /** Une réservation en attente doit conserver l'ensemble de ses allocations, pas seulement une ligne. */
    private function assertAllocationsIntact(Booking $booking): void
    {
        if ($booking->spa->isReferenced()) {
            return; // aucune ressource modélisée : la disponibilité est vérifiée avec l'établissement
        }

        $expected = [];
        $actual = [];
        $needs = $this->needsForQuote($booking->spa, CarbonImmutable::instance($booking->start_at), $booking->quote ?? []);
        $key = fn ($type, $participant, $treatment, $start, $end) => implode('|', [(int) $type, (int) $participant, (int) $treatment, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')]);
        foreach ($needs as $need) {
            $k = $key($need['type_id'], $need['participant_no'], $need['treatment_id'], $need['start'], $need['end']);
            $expected[$k] = ($expected[$k] ?? 0) + (int) $need['party'];
        }
        $participants = $booking->participants()->pluck('participant_no', 'id');
        $resources = $booking->spa->resources->keyBy('id');
        foreach ($booking->allocations()->where('status', 'active')->get() as $allocation) {
            $resource = $resources->get($allocation->resource_id);
            if (! $resource || $resource->status !== 'active' || (int) $resource->resource_type_id !== (int) $allocation->resource_type_id) {
                throw BookingException::make('allocations_missing', 'allocations_missing', [], 409);
            }
            $k = $key($allocation->resource_type_id, $participants->get($allocation->booking_participant_id, 0), $allocation->treatment_id, $allocation->start_at, $allocation->end_at);
            $actual[$k] = ($actual[$k] ?? 0) + (int) $allocation->party;
        }
        ksort($expected);
        ksort($actual);
        if (! $expected || $actual !== $expected) {
            throw BookingException::make('allocations_missing', 'allocations_missing', [], 409);
        }
    }

    private function sameCustomer(Booking $booking, array $customer): bool
    {
        $text = fn ($value) => mb_strtolower(trim((string) $value));
        $phone = PhoneNumber::normalize($customer['phone'] ?? null) ?? ($customer['phone'] ?? '');

        return $text($booking->first_name) === $text($customer['first_name'] ?? '')
            && $text($booking->last_name) === $text($customer['last_name'] ?? '')
            && $text($booking->email) === $text($customer['email'] ?? '')
            && $booking->phone === $phone
            && (int) ($booking->user_id ?? 0) === (int) ($customer['user_id'] ?? 0);
    }

    /** Empreinte non réversible de la connexion d'origine d'une demande. */
    public static function originHash(?string $ip): ?string
    {
        return $ip === null || $ip === '' ? null : substr(hash_hmac('sha256', $ip, (string) config('app.key')), 0, 32);
    }

    private function clientKey(array $customer): string
    {
        return mb_strtolower(trim((string) ($customer['email'] ?? ''))).'|'.self::originHash($customer['origin'] ?? null);
    }

    /**
     * Demandes en cours d'un même client : même adresse e-mail ET même connexion d'origine. L'adresse seule ne suffit pas,
     * sinon un tiers qui la saisirait pourrait épuiser le plafond de son titulaire. Une demande dont l'échéance est passée ne compte plus.
     *
     * @return Collection<int, Booking>
     */
    private function clientRequests(array $customer, array $statuses): Collection
    {
        $origin = self::originHash($customer['origin'] ?? null);
        $email = mb_strtolower(trim((string) ($customer['email'] ?? '')));

        return Booking::query()->where('source', 'online')->where('email', $email)->whereIn('status', $statuses)
            ->when($origin === null, fn ($q) => $q->whereNull('origin_hash'), fn ($q) => $q->where('origin_hash', $origin))
            ->where(fn ($q) => $q->where('status', '!=', 'waiting')->orWhere('expires_at', '>', now()))
            ->get()
            // La base compare sans tenir compte des accents ni de la casse : deux adresses distinctes ne sont jamais confondues.
            ->filter(fn (Booking $b) => mb_strtolower(trim((string) $b->email)) === $email)->values();
    }

    /** Refuse la demande identique déjà en cours, puis la demande au-delà du plafond de demandes en attente. Une demande expirée, annulée, refusée ou confirmée ne compte plus. */
    private function assertClientMayRequest(Spa $spa, CarbonImmutable $start, array $quote, array $customer, string $status): void
    {
        $same = fn (Booking $b) => (int) $b->spa_id === (int) $spa->id && $b->start_at->equalTo($start) && ($b->quote['fingerprint'] ?? null) === $quote['fingerprint'];
        if ($this->clientRequests($customer, ['waiting', 'confirmed'])->contains($same)) {
            throw BookingException::make('duplicate_request', 'duplicate_request', [], 409);
        }
        if ($status !== 'waiting') {
            return;
        }
        $max = PlatformSettings::maxPendingRequests();
        if ($this->clientRequests($customer, ['waiting'])->count() >= $max) {
            throw BookingException::make('pending_limit', 'pending_limit', ['max' => $max], 429);
        }
    }

    public function assertBookable(Spa $spa): void
    {
        if (! $spa->isPublished() || ! $spa->partner?->isApproved()) {
            throw BookingException::make('spa', 'spa_not_bookable', [], 404);
        }
    }

    public function parseStart(string $date, string $time): CarbonImmutable
    {
        $dt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && preg_match('/^\d{2}:\d{2}$/', $time)
            ? CarbonImmutable::createFromFormat('Y-m-d H:i', "$date $time")
            : null;
        if (! $dt || $dt->format('Y-m-d H:i') !== "$date $time") {
            throw BookingException::make('datetime', 'invalid_datetime');
        }

        return $dt->setSecond(0);
    }
}
