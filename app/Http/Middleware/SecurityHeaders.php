<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité HTTP (HSTS, CSP, Referrer-Policy, Permissions-Policy…).
 * La CSP bloque par défaut (config hl.csp_mode) : les violations sont refusées par le
 * navigateur, envoyées à /csp-report et journalisées. Le mode « report » journalise sans bloquer.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (self::isPrivatePage($request) || config('hl.noindex')) {
            $h->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
            // Une réponse explicitement publique et mise en cache (photo d'une fiche publiée) garde son en-tête.
            if (! str_contains((string) $h->get('Cache-Control'), 'public')) {
                $h->set('Cache-Control', 'no-store, private');
                $h->set('Pragma', 'no-cache');
            }
        }

        if ($request->isSecure() && config('hl.hsts', true)) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $mode = config('hl.csp_mode', 'enforce');
        if ($mode !== 'off') {
            $name = $mode === 'enforce' ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
            $h->set($name, self::policy());
        }

        return $response;
    }

    /** Pages personnelles (lien de suivi, espaces connectés) : jamais indexées, jamais mises en cache. */
    public static function isPrivatePage(Request $request): bool
    {
        return $request->is('reservation/*', '*/reservation/*', '*/retrouver-ma-reservation', '*/avis/*', '*/spa/*/reserver', 'admin', 'admin/*', 'partner', 'partner/*', 'partenaire', 'partenaire/*');
    }

    public static function policy(): string
    {
        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            // Livewire/Alpine/Filament nécessitent inline + eval ; Leaflet via unpkg.
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://unpkg.com",
            "style-src 'self' 'unsafe-inline' https://unpkg.com",
            // Police Inter servie localement (public/fonts/inter) : aucune source externe de police.
            "font-src 'self' data:",
            "img-src 'self' data: blob: https://unpkg.com https://tile.openstreetmap.org https://*.tile.openstreetmap.org https://ui-avatars.com",
            "connect-src 'self'",
            "worker-src 'self' blob:",
            'report-uri /csp-report',
        ];

        $extra = trim((string) config('hl.csp_extra', ''));

        return implode('; ', $directives).($extra !== '' ? '; '.$extra : '');
    }
}
