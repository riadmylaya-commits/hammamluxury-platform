<?php

namespace Tests\Engine;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

/** Espaces partenaire et administrateur en espagnol et en arabe (préparés, inactifs) : chaque page s'affiche, sans texte français ni clé brute, de droite à gauche en arabe. */
class PanelLocalesTest extends BookingFlowTestCase
{
    public function test_panels_stay_limited_to_french_and_english(): void
    {
        $this->assertSame(['fr', 'en'], config('hl.panel_locales'));
    }

    public function test_every_panel_page_renders_in_spanish_and_arabic_without_french_or_raw_keys(): void
    {
        config(['hl.offered_locales' => ['fr', 'en', 'es', 'ar']]); // arabe suspendu : rétabli ici pour garder son rendu sous contrôle en vue d'une réactivation
        config(['hl.panel_locales' => ['fr', 'en', 'es', 'ar'], 'hl.features.promotions' => true]);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]);
        $owner = $this->spa->partner->user;

        $french = [];
        foreach (['admin', 'partner', 'billing', 'security'] as $file) {
            foreach (Arr::dot(require lang_path("fr/$file.php")) as $text) {
                if (is_string($text) && mb_strlen($text) >= 14 && preg_match('/[éèêàçùâîô]/u', $text) && ! str_contains($text, ':') && ! str_contains($text, '|')) {
                    $french[] = e($text);
                }
            }
        }

        $pages = 0;
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! in_array('GET', $route->methods(), true) || ! preg_match('/^filament\.(admin|partner)\.(pages|resources)\./', $name)) {
                continue;
            }
            $params = $route->parameterNames();
            if (array_diff($params, ['tenant'])) {
                continue; // pages de détail : dépendent d'un enregistrement
            }
            $user = str_starts_with($name, 'filament.admin.') ? $admin : $owner;
            $url = route($name, in_array('tenant', $params, true) ? ['tenant' => $this->spa->slug] : []);

            foreach (['es', 'ar'] as $locale) {
                $user->forceFill(['locale' => $locale])->save();
                $response = $this->actingAs($user)->get($url);
                if ($response->status() !== 200) {
                    continue; // page fermée par configuration (redirection, 403)
                }
                $pages++;
                $html = $response->getContent();
                if ($locale === 'ar' && getenv('HL_DUMP')) {
                    file_put_contents('/tmp/ar-pages.html', "\n<!-- $name -->\n".$html, FILE_APPEND);
                }
                $this->assertStringContainsString('lang="'.$locale.'"', $html, "$locale $name");
                $this->assertStringContainsString('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', $html, "$locale $name");
                $this->assertDoesNotMatchRegularExpression('/>\s*(admin|partner|billing|security|ui|booking|support)\.[a-z0-9_.]+\s*</', $html, "$locale $name : clé brute");
                foreach ($french as $text) {
                    $this->assertStringNotContainsString($text, $html, "$locale $name : texte français");
                }
            }
        }
        $this->assertGreaterThan(40, $pages);
    }
}
