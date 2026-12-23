<?php

namespace App\Livewire\Site;

use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingService;
use App\Domain\Booking\CapacityEngine;
use App\Domain\Booking\QuoteBuilder;
use App\Domain\Catalogue\CatalogueService;
use App\Domain\Catalogue\Presentation;
use App\Domain\Phone\PhoneNumber;
use App\Domain\Phone\PhoneRule;
use App\Models\Spa;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Parcours de réservation invité en 4 étapes : soin(s) + personnes + extras → date & heure → coordonnées → confirmation.
 * Aucune logique de prix ou de disponibilité ici : tout passe par QuoteBuilder / CapacityEngine / BookingService.
 */
#[Layout('components.layouts.site')]
class BookingFlow extends Component
{
    public Spa $spa;

    public int $step = 1;

    #[Url(as: 'soin')]
    public ?int $treatment = null;

    public int $party = 1;

    #[Url(as: 'tarif')]
    public string $rate = 'standard';

    public bool $advanced = false;

    /** Étape 1 : après sélection, la liste des prestations est repliée ; ce drapeau la redéploie à la demande du client. */
    public bool $showAll = false;

    /** Mode « un soin par personne » : index de la personne dont on choisit le soin dans la fenêtre de sélection (null = fermée). */
    public ?int $picker = null;

    /** @var array<int, array{treatment:int|null, extras:array<int,int>}> mode avancé : un soin par personne */
    public array $participants = [];

    /** @var array<int,int> mode simple : extra id ⇒ quantité */
    public array $extras = [];

    #[Url]
    public string $date = '';

    public string $time = '';

    public string $month = '';

    /** @var string[] */
    public array $slots = [];

    public string $slotsReason = '';

    public string $intentToken = '';

    /** Échéance affichée au client lors du dernier rendu (Y-m-d H:i). */
    public string $shownDeadline = '';

    public string $endAt = '';

    public string $first_name = '';

    public string $last_name = '';

    public string $email = '';

    public string $phone = '';

    public string $phoneCountry = PhoneNumber::DEFAULT_COUNTRY;

    public string $hotel = '';

    public string $note = '';

    public bool $terms = false;

    public string $error = '';

    public function mount(Spa $spa, CatalogueService $catalogue): void
    {
        abort_unless($catalogue->bookableSpas()->whereKey($spa->id)->exists(), 404);
        $this->spa = $spa->load('hours');
        $this->date = CatalogueService::parseDate($this->date)?->format('Y-m-d') ?? '';
        $this->month = ($this->date ? CarbonImmutable::parse($this->date) : CarbonImmutable::now())->format('Y-m');
        $this->phoneCountry = PhoneNumber::DEFAULT_COUNTRY;
        if ($this->treatment && ! $this->catalogue()->firstWhere('id', $this->treatment)) {
            $this->treatment = null;
        }
        $this->clampParty();
    }

    // ---------- Étape 1 : soin, personnes, extras ----------

    public function selectTreatment(int $id): void
    {
        if (! $this->catalogue()->firstWhere('id', $id)) {
            return;
        }
        $this->treatment = $id;
        $this->showAll = false;
        $this->extras = [];
        $this->clampParty();
        $this->syncRate();
    }

    public function toggleList(): void
    {
        $this->showAll = ! $this->showAll;
    }

    public function setRate(string $rate): void
    {
        $this->rate = $rate === 'non_refundable' && $this->nrAvailable() ? 'non_refundable' : 'standard';
    }

    /** Le tarif non remboursable n'est proposé que si toutes les prestations choisies le prévoient. */
    public function nrAvailable(): bool
    {
        $ids = $this->advanced ? array_filter(array_column($this->participants, 'treatment')) : array_filter([$this->treatment]);
        if (! $ids) {
            return false;
        }
        foreach ($ids as $id) {
            if (! ($this->catalogue()->firstWhere('id', (int) $id)['nr_discount_pct'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function syncRate(): void
    {
        if ($this->rate === 'non_refundable' && ! $this->nrAvailable()) {
            $this->rate = 'standard';
        }
    }

    public function changeParty(int $delta): void
    {
        $wanted = max(1, min(config('hl.max_participants'), $this->party + $delta));
        $t = $this->advanced ? null : $this->catalogue()->firstWhere('id', $this->treatment);
        if ($t && $delta > 0 && $wanted > $t['party_max'] && $t['party_min'] <= 1) {
            // Soin individuel : au-delà de sa capacité, on passe en « un soin par personne » (ce soin pour chacun) au lieu de bloquer le « + ».
            $this->party = $wanted;
            $this->toggleAdvanced();

            return;
        }
        $this->party = $wanted;
        $this->clampParty();
        $this->syncParticipants();
    }

    /** « Même soin pour tout le groupe » (same) ou « Un soin différent pour chaque personne » (each). */
    public function setMode(string $mode): void
    {
        if (($mode === 'each') !== $this->advanced) {
            $this->toggleAdvanced();
        }
    }

    public function openPicker(int $i): void
    {
        $this->picker = $this->advanced && isset($this->participants[$i]) ? $i : null;
    }

    public function closePicker(): void
    {
        $this->picker = null;
    }

    public function pickTreatment(int $i, int $id): void
    {
        $t = $this->catalogue()->firstWhere('id', $id);
        if ($t && $t['party_min'] <= 1) {
            $this->setParticipantTreatment($i, $id);
        }
    }

    /** Un soin « par personne » ne peut pas être un forfait duo/famille à effectif imposé (réservé en mode « même soin »). */
    private function perPersonTreatment(?int $id): ?int
    {
        $t = $id ? $this->catalogue()->firstWhere('id', $id) : null;

        return $t && $t['party_min'] <= 1 ? $id : null;
    }

    public function toggleAdvanced(): void
    {
        $this->advanced = ! $this->advanced;
        $this->picker = null;
        if ($this->advanced) {
            $this->party = max(2, $this->party);
            $this->participants = [];
            $shared = $this->perPersonTreatment($this->treatment);
            for ($i = 0; $i < $this->party; $i++) {
                $this->participants[$i] = ['treatment' => $shared, 'extras' => $shared ? $this->extras : []];
            }
        } else {
            $this->treatment = $this->participants[0]['treatment'] ?? $this->treatment;
            $this->extras = $this->participants[0]['extras'] ?? [];
            $this->clampParty();
        }
    }

    public function setParticipantTreatment(int $i, int $id): void
    {
        if (isset($this->participants[$i])) {
            $this->participants[$i] = ['treatment' => $id, 'extras' => []];
        }
    }

    public function toggleExtra(int $extraId, ?int $participant = null): void
    {
        $t = $participant === null ? $this->treatment : ($this->participants[$participant]['treatment'] ?? null);
        $def = collect($this->catalogue()->firstWhere('id', $t)['extras'] ?? [])->firstWhere('id', $extraId);
        if (! $def) {
            return;
        }
        $bag = $participant === null ? $this->extras : $this->participants[$participant]['extras'];
        $qty = ($bag[$extraId] ?? 0) + 1;
        if ($qty > $def['max_qty']) {
            unset($bag[$extraId]);
        } else {
            $bag[$extraId] = $qty;
        }
        if ($participant === null) {
            $this->extras = $bag;
        } else {
            $this->participants[$participant]['extras'] = $bag;
        }
    }

    // ---------- Étape 2 : date & heure ----------

    public function shiftMonth(int $delta): void
    {
        $m = CarbonImmutable::parse($this->month.'-01')->addMonths($delta);
        $min = CarbonImmutable::now()->startOfMonth();
        $max = $min->addMonths(6);
        $this->month = max($min, min($max, $m))->format('Y-m');
    }

    public function pickDate(string $date): void
    {
        $this->date = $date;
        $this->time = '';
        $this->intentToken = '';
        $this->loadSlots();
    }

    public function pickTime(string $time): void
    {
        $this->time = $time;
        $this->error = '';
    }

    public function loadSlots(): void
    {
        $quote = $this->quote();
        if (! $this->date || ! $quote['ok']) {
            $this->slots = [];
            $this->slotsReason = implode(' ', $quote['errors'] ?? []);

            return;
        }
        $av = app(CapacityEngine::class)->availability($this->spa, $this->date, $quote['items']);
        $this->slots = $av['times'];
        $this->slotsReason = $av['reason'];
    }

    // ---------- Navigation ----------

    public function next(): void
    {
        $this->error = '';
        if ($this->step === 1) {
            $q = $this->quote();
            if (! $q['ok']) {
                $this->error = implode(' ', $q['errors']);

                return;
            }
            $this->step = 2;
            if ($this->date) {
                $this->loadSlots();
            }
        } elseif ($this->step === 2) {
            if (! $this->date || ! $this->time) {
                return;
            }
            try {
                $p = app(BookingService::class)->prepare($this->spa, $this->request());
                $this->intentToken = $p['intent']['token'];
                $this->endAt = $p['end_at'];
                $this->step = 3;
            } catch (BookingException $e) {
                $this->error = $e->reason === 'unavailable' ? __('ui.slot_gone') : $e->getMessage();
                $this->time = '';
                $this->loadSlots();
            }
        }
    }

    public function back(): void
    {
        $this->error = '';
        $this->step = max(1, $this->step - 1);
    }

    public function submit(): void
    {
        $this->validate([
            'first_name' => 'required|string|max:90',
            'last_name' => 'required|string|max:90',
            'email' => 'required|email|max:190',
            'phoneCountry' => 'required|string|size:2',
            'phone' => ['required', 'string', 'max:25', new PhoneRule($this->phoneCountry)],
            'hotel' => 'nullable|string|max:190',
            'note' => 'nullable|string|max:1000',
            'terms' => 'accepted',
        ]);
        $key = 'booking-submit:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->error = __('ui.too_many_attempts');

            return;
        }
        RateLimiter::hit($key, 60);
        $customer = [
            'first_name' => $this->first_name, 'last_name' => $this->last_name, 'email' => $this->email,
            'phone' => PhoneNumber::normalize($this->phone, $this->phoneCountry), 'hotel' => $this->hotel ?: null, 'note' => $this->note ?: null, 'origin' => request()->ip(),
        ];
        try {
            $booking = app(BookingService::class)->confirmIntent($this->spa, $this->intentToken, $customer, $this->shownDeadline);
        } catch (BookingException $e) {
            // Page restée ouverte : l'échéance qui allait être enregistrée n'est plus celle affichée ; elle est réaffichée et le client envoie à nouveau.
            if ($e->reason === 'deadline_changed') {
                $this->error = __('ui.deadline_updated', ['deadline' => Presentation::dateTime(CarbonImmutable::parse($e->getMessage()), true)]);

                return;
            }
            // « too_soon » : horaires ou fermeture modifiés pendant que la page était ouverte, la réponse ne peut plus précéder le rendez-vous.
            if (in_array($e->reason, ['unavailable', 'too_soon', 'intent_expired', 'intent_replayed', 'price_changed', 'busy'], true)) {
                $this->error = in_array($e->reason, ['unavailable', 'too_soon'], true) ? __('ui.slot_gone') : $e->getMessage();
                $this->step = 2;
                $this->time = '';
                $this->intentToken = '';
                $this->loadSlots();

                return;
            }
            $this->error = $e->getMessage();

            return;
        }
        $this->redirectRoute('booking.show', ['token' => $booking->manage_token, 'new' => 1]);
    }

    // ---------- Helpers ----------

    /** Requête au format QuoteBuilder::fromRequest / BookingService::prepare */
    public function request(): array
    {
        $this->syncRate();
        $req = ['date' => $this->date, 'time' => $this->time, 'rate' => $this->rate];
        if ($this->advanced) {
            $req['participants'] = array_values(array_map(fn ($p) => ['treatment' => $p['treatment'], 'extras' => $p['extras']], $this->participants));
        } else {
            $req += ['treatment' => $this->treatment, 'party' => $this->party, 'extras' => $this->extras];
        }

        return $req;
    }

    public function quote(): array
    {
        if (! $this->treatment && ! $this->advanced) {
            return ['ok' => false, 'errors' => [], 'total' => 0, 'duration_min' => 0, 'lines' => [], 'party' => $this->party];
        }
        if ($this->advanced && in_array(null, array_column($this->participants, 'treatment'), true)) {
            return ['ok' => false, 'errors' => [__('ui.choose_treatment_each')], 'total' => 0, 'duration_min' => 0, 'lines' => [], 'party' => $this->party];
        }
        try {
            return app(QuoteBuilder::class)->fromRequest($this->spa, $this->request());
        } catch (BookingException $e) {
            return ['ok' => false, 'errors' => [$e->getMessage()], 'total' => 0, 'duration_min' => 0, 'lines' => [], 'party' => $this->party];
        }
    }

    public function catalogue(): Collection
    {
        return once(fn () => app(CatalogueService::class)->treatments($this->spa));
    }

    /** @return array<int, array{date:string, day:int, open:bool, past:bool}> */
    public function calendar(): array
    {
        $first = CarbonImmutable::parse($this->month.'-01');
        $today = CarbonImmutable::now()->startOfDay();
        $openDays = $this->spa->hours->pluck('weekday')->unique()->all();
        $days = [];
        for ($i = 0; $i < ($first->dayOfWeekIso - 1); $i++) {
            $days[] = null;
        }
        for ($d = $first; $d->month === $first->month; $d = $d->addDay()) {
            $days[] = ['date' => $d->format('Y-m-d'), 'day' => $d->day, 'open' => in_array($d->dayOfWeekIso - 1, $openDays, true), 'past' => $d < $today];
        }

        return $days;
    }

    private function clampParty(): void
    {
        $t = $this->catalogue()->firstWhere('id', $this->treatment);
        if ($t && ! $this->advanced) {
            $this->party = max($t['party_min'], min($t['party_max'], $this->party));
        }
    }

    private function syncParticipants(): void
    {
        if (! $this->advanced) {
            return;
        }
        $this->participants = array_slice($this->participants, 0, $this->party);
        while (count($this->participants) < $this->party) {
            $this->participants[] = ['treatment' => $this->perPersonTreatment($this->participants[0]['treatment'] ?? $this->treatment), 'extras' => []];
        }
        if ($this->picker !== null && ! isset($this->participants[$this->picker])) {
            $this->picker = null;
        }
        if ($this->party < 2) {
            $this->advanced = false;
        }
    }

    /** Heure limite de réponse si le créneau choisi relève de la « dernière minute », sinon null. */
    private function lastMinuteUntil(): ?string
    {
        if (! $this->date || ! $this->time || $this->spa->instantBookingActive()) {
            return null;
        }
        $bookings = app(BookingService::class);
        [$until, $lastMinute] = $bookings->requestDeadline($this->spa, $bookings->parseStart($this->date, $this->time));

        if (! $lastMinute) {
            return null;
        }

        // Hors horaires communs, l'échéance tombe un autre jour : la date est indiquée avec l'heure.
        if (BookingService::outsideServiceHours(null, $this->spa)) {
            return Presentation::dateTime($until);
        }

        return Presentation::clock($until).($until->isSameDay(now()) ? '' : ' ('.Presentation::date($until).')');
    }

    /** Échéance exacte qu'aurait la demande envoyée à cet instant (identique à celle enregistrée à l'envoi), ou null hors étape 3 / confirmation immédiate. */
    private function currentDeadline(): ?CarbonImmutable
    {
        if ($this->step !== 3 || ! $this->date || ! $this->time || $this->spa->instantBookingActive()) {
            return null;
        }
        $bookings = app(BookingService::class);

        return $bookings->requestDeadline($this->spa, $bookings->parseStart($this->date, $this->time))[0];
    }

    public function render(): View
    {
        // Mémorisée à chaque affichage (toutes les 60 s) : l'envoi est refusé si l'échéance a changé depuis.
        $deadline = $this->currentDeadline();
        $this->shownDeadline = $deadline?->format('Y-m-d H:i') ?? '';

        return view('livewire.site.booking-flow', [
            'treatments' => $this->catalogue(),
            'quote' => $this->quote(),
            'calendar' => $this->step === 2 ? $this->calendar() : [],
            'lastMinuteUntil' => $this->lastMinuteUntil(),
            'offHours' => BookingService::outsideServiceHours(null, $this->spa),
            'responseStart' => Presentation::dateTime(BookingService::responseOpensAt(null, $this->spa), true),
            // Heure exacte d'expiration, toujours annoncée avant l'envoi de la demande.
            'deadline' => $deadline ? Presentation::dateTime($deadline, true) : null,
        ])->title(__('ui.book').' · '.$this->spa->name);
    }
}
