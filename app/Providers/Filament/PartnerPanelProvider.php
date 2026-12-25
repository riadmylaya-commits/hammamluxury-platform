<?php

namespace App\Providers\Filament;

use App\Filament\Partner\Pages\EditSpaProfile;
use App\Filament\Partner\Pages\Register as RegisterPartner;
use App\Filament\Partner\Pages\RegisterSpa;
use App\Filament\Shared\Pages\TwoFactorChallenge;
use App\Filament\Shared\Pages\TwoFactorSetup;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\PanelLocale;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Responses\PartnerRegistrationResponse;
use App\Models\Spa;
use App\Support\DocumentLogo;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Http\Responses\Auth\Contracts\RegistrationResponse;
use Filament\Navigation\MenuItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** Espace partenaire : un compte, un ou plusieurs établissements (tenant = Spa). */
class PartnerPanelProvider extends PanelProvider
{
    public function register(): void
    {
        parent::register();
        $this->app->bind(RegistrationResponse::class, PartnerRegistrationResponse::class);
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('partner')
            ->path('partenaire')
            ->login()
            ->registration(RegisterPartner::class)
            ->passwordReset()
            ->authPasswordBroker('partners')
            ->emailVerification()
            ->brandName(fn () => 'HammamLuxury · '.__('partner.panel_brand'))
            ->brandLogo(fn () => DocumentLogo::screen())
            ->darkModeBrandLogo(fn () => DocumentLogo::screen(dark: true))
            ->brandLogoHeight('2.75rem')
            ->favicon(fn () => DocumentLogo::url(DocumentLogo::FAVICON))
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->colors(['primary' => Color::hex('#1f4d3f')])
            ->font('Inter', url: asset('fonts/inter/inter.css'), provider: LocalFontProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->tenant(Spa::class, slugAttribute: 'slug')
            ->tenantRegistration(RegisterSpa::class)
            ->tenantProfile(EditSpaProfile::class)
            ->tenantMenuItems([
                'profile' => MenuItem::make()->label(fn () => __('partner.spa_profile')),
                'register' => MenuItem::make()->label(fn () => __('partner.add_spa')),
            ])
            ->discoverResources(in: app_path('Filament/Partner/Resources'), for: 'App\\Filament\\Partner\\Resources')
            ->discoverPages(in: app_path('Filament/Partner/Pages'), for: 'App\\Filament\\Partner\\Pages')
            ->pages([Pages\Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Partner/Widgets'), for: 'App\\Filament\\Partner\\Widgets')
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.shared.filepond-labels'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Persistant : une session ouverte avec un ancien mot de passe est aussi fermée sur les requêtes Livewire, pas seulement au chargement d'une page.
            ->middleware([AuthenticateSession::class, PanelLocale::class], isPersistent: true)
            ->authenticatedRoutes(function () {
                Route::get('/securite', TwoFactorSetup::class)->name('two-factor.setup');
                Route::get('/securite/verification', TwoFactorChallenge::class)->name('two-factor.challenge');
                Route::post('/langue/{locale}', [PanelLocale::class, 'switch'])->name('locale');
            })
            ->userMenuItems([
                MenuItem::make()->label(fn () => __('security.menu'))->icon('heroicon-o-shield-check')
                    ->url(fn () => route('filament.'.filament()->getId().'.two-factor.setup')),
                ...array_map(fn (string $l) => MenuItem::make()->label(['fr' => 'Français', 'en' => 'English', 'es' => 'Español', 'ar' => 'العربية'][$l])->icon('heroicon-o-language')
                    ->visible(fn () => app()->getLocale() !== $l)
                    ->postAction(fn () => route('filament.'.filament()->getId().'.locale', ['locale' => $l])), config('hl.panel_locales')),
            ])
            ->livewireComponents([TwoFactorSetup::class, TwoFactorChallenge::class])
            ->authMiddleware([Authenticate::class, RequireTwoFactor::class]);
    }
}
