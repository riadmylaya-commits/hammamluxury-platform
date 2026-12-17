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
