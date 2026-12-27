<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ in_array(app()->getLocale(), config('hl.rtl_locales'), true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <meta name="description" content="{{ $description ?? __('ui.hero_sub') }}">
    @if (config('hl.noindex') || \App\Http\Middleware\SecurityHeaders::isPrivatePage(request()))
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ url()->current() }}">
    @endif
    @foreach (config('hl.locales') as $l)
        <link rel="alternate" hreflang="{{ $l }}" href="{{ \App\Support\Seo::localized($l) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ \App\Support\Seo::localized(config('hl.locales')[0]) }}">
    @if ($favicon = \App\Support\DocumentLogo::url(\App\Support\DocumentLogo::FAVICON))
        <link rel="icon" type="image/svg+xml" href="{{ $favicon }}">
    @endif
    @if ($touch = \App\Support\DocumentLogo::url(\App\Support\DocumentLogo::TOUCH_ICON))
        <link rel="apple-touch-icon" href="{{ $touch }}">
    @endif
    @if ($share = \App\Support\DocumentLogo::url(\App\Support\DocumentLogo::SHARE))
        <meta property="og:title" content="{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}">
        <meta property="og:description" content="{{ $description ?? __('ui.hero_sub') }}">
        <meta property="og:image" content="{{ $share }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <link rel="stylesheet" href="{{ asset('fonts/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/marcellus/marcellus.css') }}">
    <link rel="stylesheet" href="{{ asset('css/hl.css') }}?v={{ filemtime(public_path('css/hl.css')) }}">
</head>
<body>
@php($dark = $dark ?? false)
<header @class(['hero' => $dark])>
    <div class="wrap">
        <nav class="nav {{ $dark ? 'dark' : '' }}">
            <a class="logo" href="{{ route('home') }}">@if ($logo = \App\Support\DocumentLogo::screen((bool) $dark))<img src="{{ $logo }}" alt="HammamLuxury" height="44">@else HammamLuxury @endif<small>{{ __('ui.tagline') }}</small></a>
            <span class="sp"></span>
            @if (request()->routeIs('booking.show'))
            <details class="navmenu">
                <summary aria-label="{{ __('ui.menu') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg><span>{{ __('ui.menu') }}</span></summary>
                <div class="navmenu-list">
                <a class="pbtn list" href="{{ route('filament.partner.auth.register') }}" title="{{ __('ui.nav_list_hint') }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg><span>{{ __('ui.nav_list') }}</span></a>
                <a class="pbtn login" href="{{ route('filament.partner.auth.login') }}" title="{{ __('ui.nav_partner_hint') }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg><span>{{ __('ui.nav_partner') }}</span></a>
                </div>
            </details>
            @else
            <div class="pro">
                <a class="pbtn list" href="{{ route('filament.partner.auth.register') }}" title="{{ __('ui.nav_list_hint') }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg><span>{{ __('ui.nav_list') }}</span></a>
                <a class="pbtn login" href="{{ route('filament.partner.auth.login') }}" title="{{ __('ui.nav_partner_hint') }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg><span>{{ __('ui.nav_partner') }}</span></a>
            </div>
            @endif
            @php($others = array_values(array_diff(config('hl.locales'), [app()->getLocale()])))
            @php($switch = fn ($l) => preg_replace('#^'.preg_quote(url('/'), '#').'/[a-z]{2}#', url('/'.$l), url()->full()))
            @if (count($others) === 1)
            <a class="lang" href="{{ $switch($others[0]) }}" hreflang="{{ $others[0] }}" lang="{{ $others[0] }}" title="{{ config('hl.locale_names')[$others[0]] }}">{{ strtoupper($others[0]) }}</a>
            @else
            <details class="navmenu langmenu">
                <summary aria-label="{{ config('hl.locale_names')[app()->getLocale()] }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg><span>{{ strtoupper(app()->getLocale()) }}</span></summary>
                <div class="navmenu-list">
                @foreach ($others as $l)
                <a class="pbtn" href="{{ $switch($l) }}" hreflang="{{ $l }}" lang="{{ $l }}" dir="{{ in_array($l, config('hl.rtl_locales'), true) ? 'rtl' : 'ltr' }}">{{ config('hl.locale_names')[$l] }}</a>
                @endforeach
                </div>
            </details>
            @endif
        </nav>
        {{ $hero ?? '' }}
    </div>
</header>
<main class="wrap">{{ $slot }}</main>
<footer><div class="wrap foot">
    <div><b>HammamLuxury</b>{{ __('ui.footer_about') }}</div>
    <div><b>{{ __('ui.footer_partner') }}</b><a href="{{ route('filament.partner.auth.register') }}">{{ __('ui.nav_list') }}</a><a href="{{ route('filament.partner.auth.login') }}">{{ __('ui.nav_partner') }}</a></div>
    <div><b>{{ __('ui.footer_help') }}</b><a href="{{ route('page', 'faq') }}">{{ __('pages.faq.nav') }}</a><a href="{{ route('contact') }}">{{ __('pages.contact.nav') }}</a><a href="{{ route('booking.recover', ['locale' => app()->getLocale()]) }}">{{ __('booking.recover.title') }}</a></div>
    <div><b>{{ __('ui.footer_legal') }}</b><a href="{{ route('page', 'cgu') }}">{{ __('pages.terms.nav') }}</a><a href="{{ route('page', 'confidentialite') }}">{{ __('pages.privacy.nav') }}</a><a href="{{ route('page', 'mentions-legales') }}">{{ __('pages.legal.nav') }}</a></div>
</div></footer>
<script src="{{ asset('js/hl-gallery.js') }}?v={{ filemtime(public_path('js/hl-gallery.js')) }}" defer></script>
<script src="{{ asset('js/hl-date.js') }}?v={{ filemtime(public_path('js/hl-date.js')) }}" defer></script>
<script>
document.addEventListener('livewire:init', function () {
    Livewire.hook('request', function (r) {
        r.fail(function () { window.dispatchEvent(new CustomEvent('hl-request-failed')); });
    });
});
(function () {
    var el = document.getElementById('spa-map');
    if (!el) return;
    // La carte est sous la première photo : elle ne se charge qu'à l'approche de l'écran, pour ne pas ralentir la photo.
    var started = false;
    function start() {
    if (started) return; started = true;
    var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'; document.head.appendChild(css);
    var js = document.createElement('script'); js.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
    js.onload = function () {
        var ll = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
        var map = L.map(el, { scrollWheelZoom: false }).setView(ll, 14);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
        // Zone approximative : un cercle, jamais de repère sur la position exacte.
        L.circle(ll, { radius: parseFloat(el.dataset.radius) || 400, color: '#8a6d3b', weight: 1, fillOpacity: 0.18 }).addTo(map);
    };
    document.head.appendChild(js);
    }
    if (!('IntersectionObserver' in window)) { start(); return; }
    var io = new IntersectionObserver(function (entries) {
        if (entries.some(function (e) { return e.isIntersecting; })) { io.disconnect(); start(); }
    }, { rootMargin: '600px 0px' });
    io.observe(el);
})();
</script>
</body>
</html>
