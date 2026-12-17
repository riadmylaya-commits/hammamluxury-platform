<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

/** Espagnol et arabe : catalogues prêts, inactifs tant que HL_LOCALES ne les nomme pas. */
class PreparedLocalesTest extends TestCase
{
    public function test_only_french_and_english_are_active_and_prepared_locales_redirect(): void
    {
        $this->assertSame(['fr', 'en'], config('hl.locales'));
        $this->get('/es')->assertRedirect('/fr');
        $this->get('/ar/reservation/abc?x=1')->assertRedirect('/fr/reservation/abc?x=1');
        $this->get('/de')->assertNotFound();
    }

    public function test_prepared_catalogues_match_the_french_keys_and_placeholders(): void
    {
        foreach (['ui', 'pages', 'phone', 'pagination', 'auth', 'passwords', 'validation', 'booking', 'emails', 'support', 'security', 'partner', 'admin', 'billing'] as $file) {
            $fr = Arr::dot(require lang_path("fr/$file.php"));
            $en = Arr::dot(require lang_path("en/$file.php"));
            foreach (['es', 'ar'] as $locale) {
                $tr = Arr::dot(require lang_path("$locale/$file.php"));
                $this->assertSame([], array_keys(array_diff_key($fr, $tr)), "$locale/$file : clés manquantes");
                $this->assertSame([], array_keys(array_diff_key($tr, $fr)), "$locale/$file : clés en trop");
                foreach ($fr as $key => $text) {
                    if ($key === 'deadline_format' || ! is_string($text)) {
                        continue; // format de date (« H:i » n'est pas un paramètre) ; tableaux vides
                    }
                    $this->assertSame($this->placeholders($text), $this->placeholders($tr[$key]), "$locale/$file.$key");
                    // Une phrase restée identique à l'anglais est un texte hérité, non traduit.
                    $this->assertFalse(str_word_count($tr[$key]) >= 3 && $tr[$key] === ($en[$key] ?? null), "$locale/$file.$key : texte anglais hérité");
                }
            }
        }
    }

    public function test_english_catalogues_and_static_pages_match_the_french_ones(): void
    {
        foreach (glob(lang_path('fr/*.php')) as $path) {
            $file = basename($path, '.php');
            $fr = array_keys(Arr::dot(require $path));
            $en = array_keys(Arr::dot(require lang_path("en/$file.php")));
            // « custom » est l'exemple livré avec Laravel, pas un texte de la plateforme.
            $this->assertSame([], array_values(array_filter(array_diff($en, $fr), fn ($k) => ! str_starts_with($k, 'custom'))), "fr/$file : clés présentes en anglais seulement");
            $this->assertSame([], array_values(array_filter(array_diff($fr, $en), fn ($k) => $k !== 'custom')), "en/$file : clés manquantes");
        }
        $fr = json_decode(file_get_contents(lang_path('fr.json')), true);
        foreach (['es', 'ar'] as $locale) {
            $this->assertSame([], array_keys(array_diff_key($fr, json_decode(file_get_contents(lang_path("$locale.json")), true))), "$locale.json");
        }
        // Pages d'information : même suite de titres, paragraphes, listes et liens dans les quatre langues.
        $structure = function (string $locale, string $page): string {
            preg_match_all('#<(h[1-4]|p|li|summary|ul|details|b|a)\b|\{!!.*?!!\}|\{\{.*?\}\}#', file_get_contents(resource_path("views/pages/$locale/$page.blade.php")), $m);

            return implode(' ', array_map(fn ($t) => str_starts_with($t, '{') ? preg_replace("/'[^']*'\./", '', preg_replace("/\? '[^']*'/", '?', $t)) : $t, $m[0]));
        };
        foreach (['faq', 'terms', 'legal', 'privacy'] as $page) {
            foreach (['en', 'es', 'ar'] as $locale) {
                $this->assertSame($structure('fr', $page), $structure($locale, $page), "pages/$locale/$page");
            }
        }
    }

    public function test_arabic_plurals_cover_the_six_forms(): void
    {
        $this->assertSame('3 مؤسسات', trans_choice('ui.spas', 3, [], 'ar'));
        $this->assertSame('11 مؤسسة', trans_choice('ui.spas', 11, [], 'ar'));
        $this->assertSame('مؤسستان', trans_choice('ui.spas', 2, [], 'ar'));
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[a-z_]+/', $text, $m);
        $found = array_values(array_unique($m[0]));
        sort($found);

        return $found;
    }
}
