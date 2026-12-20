<?php

namespace App\Models;

use App\Domain\Booking\BookingService;
use App\Domain\Catalogue\CapacityReadiness;
use App\Domain\Catalogue\Presentation;
use App\Domain\Geo\WebsiteUrl;
use App\Models\Concerns\Translatable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Spa extends Model
{
    use Translatable;

    public const STATUSES = ['draft', 'pending', 'published', 'suspended'];

    public const LISTING_TYPES = ['partner', 'referenced'];

    public const LICENSE_AUTHORITIES = ['commune', 'arrondissement', 'other'];

    /** Catégories principales soumises à l'autorisation d'exploitation des hammams. */
    public const LICENSE_EXPECTED_CATEGORIES = ['hammam', 'hammam-massage', 'hammam-prive'];

    public const LICENSE_FIELDS = ['license_number', 'license_authority', 'license_authority_other'];

    protected $guarded = [];

    protected $casts = ['instant_booking' => 'bool', 'instant_booking_at' => 'datetime', 'submitted_at' => 'datetime', 'published_at' => 'datetime',
        'owner_invited_at' => 'datetime', 'owner_access_suspended_at' => 'datetime', 'lat' => 'float', 'lng' => 'float', 'rating' => 'float', 'price_from' => 'float', 'practical_info' => 'array', 'cancellation_hours' => 'int', 'last_minute_enabled' => 'bool', 'last_minute_allowed' => 'bool', 'waiting_ttl_hours' => 'float', 'info_verified_at' => 'date', 'written_agreement_at' => 'date', 'photo_rights_verified_at' => 'date', 'is_demo' => 'bool'];

    /** Rayon du cercle affiché avant confirmation, en mètres. */
    public const ZONE_RADIUS_M = 400;

    /**
     * Zone approximative publique : centre d'une maille d'environ 440 m, jamais la position exacte.
     * L'adresse, l'itinéraire et les coordonnées ne sont remis qu'après confirmation (Booking::spaContact).
     *
     * @return array{lat: float, lng: float, radius: int}|null
     */
    public function approximateZone(): ?array
    {
        if ($this->lat === null || $this->lng === null) {
            return null;
        }
        $snap = fn (float $v) => round((floor($v / 0.004) + 0.5) * 0.004, 3);

        return ['lat' => $snap($this->lat), 'lng' => $snap($this->lng), 'radius' => self::ZONE_RADIUS_M];
    }

    /** Position sur la carte : `['lat' => ?, 'lng' => ?]`, éditable comme un seul champ de formulaire. */
    protected function location(): Attribute
    {
        return Attribute::make(
            get: fn () => ['lat' => $this->lat, 'lng' => $this->lng],
            set: fn (?array $value) => [
                'lat' => isset($value['lat']) && $value['lat'] !== '' ? (float) $value['lat'] : null,
                'lng' => isset($value['lng']) && $value['lng'] !== '' ? (float) $value['lng'] : null,
            ],
        );
    }

    protected function website(): Attribute
    {
        return Attribute::set(fn (?string $value) => WebsiteUrl::normalize($value));
    }

    /** Le lien saisi n'est suivi que s'il mène bien à Google Maps (https) : jamais vers un autre site. */
    public function hasGoogleMapsUrl(): bool
    {
        $url = parse_url((string) $this->google_maps_url);

        return ($url['scheme'] ?? null) === 'https'
            && preg_match('/^(maps\.app\.goo\.gl|goo\.gl|((www|maps)\.)?google\.[a-z.]{2,6})$/i', $url['host'] ?? '') === 1;
    }

    /** Lien « Ouvrir dans Google Maps » : la fiche Google officielle si elle est connue, sinon la position enregistrée. */
    public function mapsUrl(): ?string
    {
        if ($this->hasGoogleMapsUrl()) {
            return $this->google_maps_url;
        }
        if ($this->lat === null || $this->lng === null) {
            return null;
        }
        $q = ['api' => 1, 'query' => $this->lat.','.$this->lng];
        if (filled($this->google_place_id)) {
            $q['query_place_id'] = $this->google_place_id;
        }

        return 'https://www.google.com/maps/search/?'.http_build_query($q);
    }

    /**
     * Itinéraire Google Maps vers l'établissement lui-même : avec un Place ID, la destination est la fiche Google
     * (nom affiché), jamais le commerce voisin le plus proche des coordonnées ; sans Place ID, repli sur la position.
     */
    public function directionsUrl(): ?string
    {
        if (filled($this->google_place_id)) {
            return 'https://www.google.com/maps/dir/?'.http_build_query(['api' => 1, 'destination' => $this->name, 'destination_place_id' => $this->google_place_id, 'travelmode' => 'walking']);
        }
        if ($this->lat === null || $this->lng === null) {
            return null;
        }

        return 'https://www.google.com/maps/dir/?'.http_build_query(['api' => 1, 'destination' => $this->lat.','.$this->lng, 'travelmode' => 'walking']);
    }

    /** Vrai si les 7 jours ont exactement une même plage horaire (mode « tous les jours » de l'assistant). */
    public function hasSameHoursEveryDay(): bool
    {
        $hours = $this->hours;
        if ($hours->count() !== 7 || $hours->pluck('weekday')->unique()->count() !== 7) {
            return false;
        }

        return $hours->map(fn ($h) => $h->opens_min.'-'.$h->closes_min)->unique()->count() === 1;
    }

    protected static function booted(): void
    {
        static::saving(function (self $spa) {
            if ($spa->is_demo && $spa->status === 'published' && app()->isProduction()) {
                throw new \LogicException('A demonstration listing cannot be published in production.');
            }
            if ($spa->city_id && $spa->isDirty('city_id')) {
                $spa->city = City::find($spa->city_id)?->name_fr ?? $spa->city;
            }
            if ($spa->isDirty('practical_info')) {
                $spa->practical_info = Presentation::cleanPractical($spa->practical_info);
            }
            $spa->license_number = filled($spa->license_number) ? trim($spa->license_number) : null;
            if (! in_array($spa->license_authority, self::LICENSE_AUTHORITIES, true)) {
                $spa->license_authority = null;
            }
            if ($spa->license_authority !== 'other') {
                $spa->license_authority_other = null;
            }
        });
        static::saved(function (self $spa) {
            if ($spa->wasChanged(self::LICENSE_FIELDS) || ($spa->wasRecentlyCreated && filled($spa->license_number))) {
                ActivityLog::record('spa.license_updated', $spa, array_filter([
                    'name' => $spa->name,
                    'number' => $spa->license_number,
                    'authority' => $spa->licenseAuthorityLabel(),
                ]));
            }
        });
    }

    public function licenseExpected(): bool
    {
        return in_array($this->category, self::LICENSE_EXPECTED_CATEGORIES, true);
    }

    public function licenseAuthorityLabel(): ?string
    {
        return match ($this->license_authority) {
            null => null,
            'other' => $this->license_authority_other ?: __('partner.license_authority_other'),
            default => __('partner.license_authority_'.$this->license_authority),
        };
    }

    /** Fiche fictive : marqueur technique `is_demo`, ou à défaut photographies d'illustration du DemoSeeder. À signaler partout au visiteur. */
    public function isDemo(): bool
    {
        return (bool) $this->is_demo || $this->hasIllustrativePhotos();
    }

    /** Fiche fictive illustrée par des photographies génériques (DemoSeeder) : à signaler au visiteur. */
    public function hasIllustrativePhotos(): bool
    {
        return $this->photos->contains(fn (SpaPhoto $p) => str_starts_with((string) $p->path, SpaPhoto::DEMO_PREFIX));
    }

    /** Établissement référencé (accord écrit de publication, sans contrat commercial) : demandes sous réserve, aucune capacité modélisée. */
    /** Accord écrit de l'établissement (« agreement ») ou droits vérifiés sur ses photographies (« photos ») : préalables à toute publication. */
    public function hasPublicationConsent(?string $which = null): bool
    {
        $agreement = $this->written_agreement_at !== null && filled($this->written_agreement_ref);
        $photos = $this->photo_rights_verified_at !== null;

        return match ($which) {
            'agreement' => $agreement,
            'photos' => $photos,
            default => $agreement && $photos,
        };
    }

    public function isReferenced(): bool
    {
        return $this->listing_type === 'referenced';
    }

    /** Fiche dont les demandes sont décidées par HammamLuxury (portefeuille Admin ou reprise temporaire). */
    public function managedByAdmin(): bool
    {
        return $this->managed_by === 'admin' || (bool) $this->partner?->user?->isAdmin();
    }

    public function ownerAccessSuspended(): bool
    {
        return $this->owner_access_suspended_at !== null;
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    /** Destinataire des demandes « côté établissement » : le gestionnaire HammamLuxury en mode admin, sinon le propriétaire. */
    public function decisionUser(): ?User
    {
        if ($this->managed_by === 'admin') {
            return $this->manager ?? User::where('role', 'admin')->orderBy('id')->first();
        }

        return $this->partner?->user;
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function cityRef(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'spa_categories');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'spa_amenities');
    }

    /** Libellés traduits des expériences puis équipements, pour les fiches publiques. */
    public function featureLabels(): array
    {
        return $this->categories->where('is_active', true)->sortBy('sort_order')->map->label()
            ->merge($this->amenities->where('is_active', true)->sortBy('sort_order')->map->label())->values()->all();
    }

    public function whatsappNumber(): ?string
    {
        return $this->whatsapp ?: $this->phone;
    }

    public function isOnboarding(): bool
    {
        return $this->onboarding_step !== null;
    }

    public function photos(): HasMany
    {
        return $this->hasMany(SpaPhoto::class)->orderBy('sort_order');
    }

    public function hours(): HasMany
    {
        return $this->hasMany(SpaHour::class)->orderBy('weekday')->orderBy('opens_min');
    }

    public function resourceTypes(): HasMany
    {
        return $this->hasMany(ResourceType::class)->orderBy('sort_order');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class)->orderBy('sort_order');
    }

    public function treatments(): HasMany
    {
        return $this->hasMany(Treatment::class)->orderBy('sort_order');
    }

    public function extras(): HasMany
    {
        return $this->hasMany(Extra::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(CancellationRequest::class);
    }

    public function declines(): HasMany
    {
        return $this->hasMany(BookingDecline::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BookingMessage::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    /** Publiée pour le public : en production, une fiche fictive (`is_demo`) ne l'est jamais. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')->when(app()->isProduction(), fn ($q) => $q->where('is_demo', false));
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && ! ($this->is_demo && app()->isProduction());
    }

    /** Réservation instantanée effective : activée par l'Admin ET configuration toujours complète (sinon retour au circuit demande → confirmation). */
    public function instantBookingActive(): bool
    {
        return ! $this->isReferenced() && $this->instant_booking && CapacityReadiness::passes($this);
    }

    /** Photos servies au public : les photos isolées (hidden_at) en sont exclues. */
    public function visiblePhotos(): Collection
    {
        return $this->photos->filter(fn (SpaPhoto $p) => ! $p->isHidden())->values();
    }

    public function coverPhoto(): ?SpaPhoto
    {
        $visible = $this->visiblePhotos();

        return $visible->firstWhere('is_cover', true) ?? $visible->first();
    }

    public function slotStep(): int
    {
        return $this->slot_step_minutes ?: (int) config('hl.slot_step_minutes');
    }

    /**
     * Délai minimal (minutes) avant le début d'une prestation. Hors réservation instantanée, le créneau doit laisser à
     * l'établissement son délai de réponse (heures de service) + marge ; avec l'option « dernière minute », le délai raccourci suffit.
     */
    public function minLead(): int
    {
        $lead = $this->min_lead_minutes ?? (int) config('hl.min_lead_minutes');
        if ($this->instantBookingActive()) {
            return $lead;
        }
        $now = CarbonImmutable::now();
        $earliest = app(BookingService::class)->earliestRequestStart($this, $now);

        return max($lead, (int) ceil($now->diffInMinutes($earliest, false)));
    }

    /** Dernière minute : choisie par le partenaire, non retirée par l'Admin, jamais pour une fiche référencée ou gérée par HammamLuxury. */
    public function acceptsLastMinute(): bool
    {
        return (bool) $this->last_minute_enabled && (bool) ($this->last_minute_allowed ?? true)
            && ! $this->isReferenced() && ! $this->managedByAdmin() && ! $this->instantBookingActive();
    }

    /** Plages d'ouverture d'un jour donné, en minutes depuis minuit : [[opens, closes], …]. */
    public function openingRanges(int $weekday): array
    {
        return $this->hours->where('weekday', $weekday)->map(fn ($h) => [(int) $h->opens_min, (int) $h->closes_min])->values()->all();
    }

    /** Délai d'attente d'une demande (heures) : propre à l'établissement, sinon valeur globale. */
    public function waitingTtlHours(): float
    {
        return $this->waiting_ttl_hours > 0 ? (float) $this->waiting_ttl_hours : (float) config('hl.waiting_ttl_hours');
    }

    /** Délai de réponse lisible : « 2 h », « 1 h 30 », « 30 min ». */
    public function waitingTtlLabel(): string
    {
        $minutes = (int) round($this->waitingTtlHours() * 60);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        if ($h === 0) {
            return $m.' min';
        }

        return $m === 0 ? $h.' h' : sprintf('%d h %02d', $h, $m);
    }

    public function refreshPriceFrom(): void
    {
        $this->price_from = $this->treatments()->where('status', 'active')->min('price_solo');
        $this->save();
    }
}
