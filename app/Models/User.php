<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable implements FilamentUser, HasLocalePreference, HasTenants, MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'partner', 'client'];

    protected $fillable = ['name', 'first_name', 'last_name', 'email', 'password', 'role', 'phone', 'whatsapp', 'locale', 'email_verified_at'];

    protected static function booted(): void
    {
        static::saving(function (self $user) {
            if ($user->first_name || $user->last_name) {
                $user->name = trim($user->first_name.' '.$user->last_name);
            }
        });
    }

    public function whatsappNumber(): ?string
    {
        return $this->whatsapp ?: $this->phone;
    }

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_demo' => 'bool',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function partner(): HasOne
    {
        return $this->hasOne(Partner::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPartner(): bool
    {
        return $this->role === 'partner';
    }

    /** Propriétaire dont toutes les fiches sont suspendues : plus aucun accès à l'espace partenaire (un compte sans fiche garde l'accès). */
    public function allSpasSuspended(): bool
    {
        $spas = $this->partner?->spas();

        return $spas !== null && $spas->exists() && ! (clone $spas)->whereNull('owner_access_suspended_at')->exists();
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /** La 2FA est obligatoire pour les administrateurs, facultative pour les partenaires. */
    public function mustEnableTwoFactor(): bool
    {
        return $this->isAdmin() && config('hl.security.admin_2fa_required', true);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isAdmin(),
            'partner' => $this->isAdmin() || ($this->isPartner() && ! $this->allSpasSuspended()),
            default => false,
        };
    }

    /** @return Collection<int, Spa> */
    public function getTenants(Panel $panel): Collection
    {
        if ($this->isAdmin()) {
            return Spa::orderBy('name')->get();
        }

        return $this->partner?->spas()->whereNull('owner_access_suspended_at')->orderBy('name')->get() ?? new Collection;
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $this->isAdmin() || ($tenant instanceof Spa && ! $tenant->ownerAccessSuspended() && $tenant->partner_id === $this->partner?->id);
    }

    public function preferredLocale(): ?string
    {
        return $this->locale ?: config('app.locale');
    }
}
