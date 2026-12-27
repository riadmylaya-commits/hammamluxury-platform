<?php

namespace App\Models;

use App\Domain\Media\PhotoPathPolicy;
use App\Domain\Media\PhotoProcessor;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SpaPhoto extends Model
{
    use Translatable;

    /** Disque privé (hors dossier public) : les fichiers ne sont servis que par la route `spa.photo`. */
    public const DISK = 'local';

    /** Photographies d'illustration des fiches fictives : jamais celles d'un établissement réel. */
    public const DEMO_PREFIX = 'spas/demo/';

    protected $guarded = [];

    protected $casts = ['is_cover' => 'bool', 'hidden_at' => 'datetime'];

    protected static function booted(): void
    {
        // Signed-in context (forms, Livewire): full ownership policy. Trusted context without a
        // user (seeders, console, fixtures): the path must still be safe.
        static::saving(function (self $photo) {
            if (! is_string($photo->path) || ! PhotoPathPolicy::isSafe($photo->path)) {
                throw ValidationException::withMessages(['path' => __('partner.photo_path_error')]);
            }
            if (auth()->check()) {
                $spa = Spa::findOrFail($photo->spa_id);
                PhotoPathPolicy::assertCanManage($spa);
                PhotoPathPolicy::assertCanAttach($spa, $photo->path);
            }
        });
        // Photographie ajoutée ou remplacée par quelqu'un d'autre que l'Admin : la vérification des droits est à refaire.
        static::saved(function (self $photo) {
            if (($photo->wasRecentlyCreated || $photo->wasChanged('path')) && ! auth()->user()?->isAdmin()) {
                Spa::whereKey($photo->spa_id)->whereNotNull('photo_rights_verified_at')->update(['photo_rights_verified_at' => null]);
            }
        });
    }

    public function spa(): BelongsTo
    {
        return $this->belongsTo(Spa::class);
    }

    public function url(): string
    {
        // Unsafe legacy values remain untouched in storage but are never exposed as URLs.
        if (! PhotoPathPolicy::isSafe((string) $this->path)) {
            return '';
        }

        return PhotoPathPolicy::isExternal($this->path) ? $this->path : route('spa.photo', $this);
    }

    /** Largeurs réduites proposées au navigateur ; l'original (1 600 px au plus) reste la plus grande. */
    public const WIDTHS = [480, 800, 1000, 1200];

    /** Liste « srcset » : le navigateur choisit la largeur adaptée à l'écran. Vide pour une photo externe ou non sûre. */
    public function srcset(): string
    {
        $url = $this->url();
        if ($url === '' || PhotoPathPolicy::isExternal((string) $this->path)) {
            return '';
        }

        return collect(self::WIDTHS)->map(fn (int $w) => route('spa.photo', [$this, 'w' => $w]).' '.$w.'w')
            ->push($url.' '.PhotoProcessor::MAX_EDGE.'w')->implode(', ');
    }

    /** Visible de tous dès que la fiche est publiée (partenaire approuvé) ; sinon réservée à l'Admin et au propriétaire. */
    public function isPubliclyVisible(): bool
    {
        $spa = $this->spa;

        return ! $this->isHidden() && $spa !== null && $spa->isPublished() && $spa->partner?->status === 'approved';
    }

    /** Isolée (provenance ou droits à confirmer) : visible de l'Admin et du propriétaire seulement. */
    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('hidden_at');
    }

    /** Disque qui contient réellement le fichier : privé, ou public pour un fichier non encore migré. */
    public function storedDisk(): ?string
    {
        foreach ([self::DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($this->path)) {
                return $disk;
            }
        }

        return null;
    }
}
