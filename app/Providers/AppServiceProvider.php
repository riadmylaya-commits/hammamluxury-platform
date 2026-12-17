<?php

namespace App\Providers;

use App\Domain\Booking\CancellationService;
use App\Events\BookingCreated;
use App\Events\BookingExpired;
use App\Events\BookingStatusChanged;
use App\Events\CancellationArbitrationRequired;
use App\Http\Middleware\SetLocale;
use App\Listeners\SendBookingNotifications;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        // E-mails : présentation de droite à gauche dès que la langue de rendu est l'arabe (thème resources/views/vendor/mail/html/themes/rtl.css).
        $mailTheme = fn (string $locale) => config(['mail.markdown.theme' => in_array($locale, config('hl.rtl_locales', []), true) ? 'rtl' : 'default']);
        $mailTheme($this->app->getLocale());
        Event::listen(LocaleUpdated::class, fn (LocaleUpdated $e) => $mailTheme($e->locale));
        TrustProxies::at(config('hl.trusted_proxies'));
        Livewire::addPersistentMiddleware([SetLocale::class]);
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));

        Event::listen(BookingCreated::class, [SendBookingNotifications::class, 'handleCreated']);
        Event::listen(BookingStatusChanged::class, [SendBookingNotifications::class, 'handleStatus']);
        Event::listen(BookingExpired::class, [SendBookingNotifications::class, 'handleExpired']);
        Event::listen(CancellationArbitrationRequired::class, fn (CancellationArbitrationRequired $e) => app(CancellationService::class)->notifyArbitration($e->request));
    }
}
