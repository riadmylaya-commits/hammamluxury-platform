<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Langue des espaces Admin et partenaire : celle du compte connecté, sinon la langue par défaut. */
class PanelLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale;
        app()->setLocale(in_array($locale, config('hl.panel_locales'), true) ? $locale : config('app.locale'));

        return $next($request);
    }

    /** Sélecteur du menu du compte : enregistre la langue puis revient à la page d'origine. */
    public static function switch(Request $request, string $locale): Response
    {
        abort_unless(in_array($locale, config('hl.panel_locales'), true), 404);
        $request->user()->forceFill(['locale' => $locale])->save();

        return redirect()->to(url()->previous(filament()->getUrl() ?? '/'));
    }
}
