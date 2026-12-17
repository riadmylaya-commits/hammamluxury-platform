<?php

namespace App\Domain\Catalogue;

use Carbon\CarbonInterface;

/**
 * Vocabulaire fermé utilisé pour la présentation des formules et des infos pratiques :
 * services inclus, badge mis en avant, infos pratiques de l'établissement. Les libellés vivent dans lang/{fr,en}/ui.php.
 */
class Presentation
{
    public const INCLUDED = ['tea', 'pastries', 'pool', 'robe', 'towels', 'slippers', 'rest_room', 'terrace', 'products', 'hammam_kit'];

    public const BADGES = ['signature', 'popular'];

    public const GENDER = ['mixed', 'separate', 'women_only', 'men_only', 'private'];

    public const LANGUAGES = ['fr', 'en', 'ar', 'es', 'de', 'it'];

    /** @var list<string> clés d'infos pratiques stockées dans `spas.practical_info` */
    public const PRACTICAL_KEYS = ['gender', 'children', 'pregnant', 'accessible', 'languages', 'bring', 'notes', 'bring_en', 'notes_en'];

    /** @return array<string, string> */
    public static function includedOptions(): array
    {
        return collect(self::INCLUDED)->mapWithKeys(fn ($k) => [$k => __('ui.included.'.$k)])->all();
    }

    /** @return array<string, string> */
    public static function badgeOptions(): array
    {
        return collect(self::BADGES)->mapWithKeys(fn ($k) => [$k => __('ui.badge.'.$k)])->all();
    }

    /** @return array<string, string> */
    public static function genderOptions(): array
    {
        return collect(self::GENDER)->mapWithKeys(fn ($k) => [$k => __('ui.practical.gender_'.$k)])->all();
    }

    /** @return array<string, string> */
    public static function languageOptions(): array
    {
        return collect(self::LANGUAGES)->mapWithKeys(fn ($k) => [$k => __('ui.practical.lang_'.$k)])->all();
    }

    /** @return array<string, string> options oui / non / sur demande */
    public static function yesNoAskOptions(): array
    {
        return ['yes' => __('ui.practical.yes'), 'no' => __('ui.practical.no'), 'ask' => __('ui.practical.ask')];
    }

    /** Ne garde que les clés connues et les valeurs renseignées. */
    public static function cleanPractical(?array $info): ?array
    {
        if (! $info) {
            return null;
        }
        $out = [];
        foreach (self::PRACTICAL_KEYS as $k) {
            $v = $info[$k] ?? null;
            if (is_array($v)) {
                $v = array_values(array_intersect($v, self::LANGUAGES));
            } elseif (is_string($v)) {
                $v = trim($v);
            }
            if ($v !== null && $v !== '' && $v !== []) {
                $out[$k] = $v;
            }
        }

        return $out ?: null;
    }

    /** @return list<string> clés incluses valides, dans l'ordre de référence */
    public static function cleanIncluded(?array $keys): array
    {
        return array_values(array_intersect(self::INCLUDED, $keys ?? []));
    }

    /**
     * Infos pratiques prêtes à afficher : liste de [label, value] traduits, vide si rien de renseigné.
     *
     * @return list<array{label:string, value:string}>
     */
    public static function practicalRows(?array $info): array
    {
        $info = self::cleanPractical($info) ?? [];
        $rows = [];
        if (isset($info['gender'])) {
            $rows[] = ['label' => __('ui.practical.gender'), 'value' => __('ui.practical.gender_'.$info['gender'])];
        }
        foreach (['children', 'pregnant', 'accessible'] as $k) {
            if (isset($info[$k])) {
                $rows[] = ['label' => __('ui.practical.'.$k), 'value' => __('ui.practical.'.$info[$k])];
            }
        }
        if (! empty($info['languages'])) {
            $rows[] = ['label' => __('ui.practical.languages'), 'value' => collect($info['languages'])->map(fn ($l) => __('ui.practical.lang_'.$l))->implode(', ')];
        }
        foreach (['bring', 'notes'] as $k) {
            $value = app()->getLocale() === 'en' && ! empty($info[$k.'_en']) ? $info[$k.'_en'] : ($info[$k] ?? null);
            if (! empty($value)) {
                $rows[] = ['label' => __('ui.practical.'.$k), 'value' => $value];
            }
        }

        return $rows;
    }

    /** 105 → « 1h45 », 60 → « 1h », 45 → « 45 min ». */
    /** Nom d'affichage sans la durée répétée en fin de libellé (« Rituel 1h45 » → « Rituel ») lorsqu'elle correspond à la durée réelle. */
    public static function nameWithoutDuration(string $name, int $minutes): string
    {
        $stripped = preg_replace_callback('/\s*[-–—(]?\s*(?:(\d{1,2})\s?h\s?(\d{2})?|(\d{1,3})\s?(?:mn|min|minutes))\s*\)?(?=$|\s*\()/iu', function (array $m) use ($minutes): string {
            $found = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : ((int) $m[1] * 60 + (int) ($m[2] ?? 0));

            return $found === $minutes ? '' : $m[0];
        }, trim($name), 1);
        $stripped = trim((string) preg_replace('/\s*\(/', ' (', (string) $stripped), " \t-–—·");

        return $stripped !== '' ? $stripped : $name;
    }

    /** Texte libre : « 45 min », « 1 h », « 250 MAD » ne sont jamais coupés entre le nombre et l'unité. */
    public static function keepUnits(?string $text): ?string
    {
        return $text === null ? null : preg_replace('/(\d) (?=(?:min|minutes?|h|heures?|hours?|MAD|DH|%|pers)\b)/u', "$1\u{00A0}", $text);
    }

    /** Heure dans une phrase : « 10h30 » en français, « 10:30 » en anglais (24 h dans les deux langues). */
    public static function clock(\DateTimeInterface $at): string
    {
        return $at->format(app()->getLocale() === 'fr' ? 'H\\hi' : 'H:i');
    }

    /** Date et heure dans une phrase : « 9 décembre 2026 à 08h30 » / « December 9, 2026 at 08:30 ». */
    public static function dateTime(?CarbonInterface $at, bool $weekday = false): string
    {
        if (! $at) {
            return '';
        }
        $date = self::date($at, $weekday);

        return $date.(['fr' => ' à ', 'es' => ' a las ', 'ar' => ' على الساعة '][app()->getLocale()] ?? ' at ').self::clock($at);
    }

    /** Date seule : « dimanche 6 décembre 2026 » / « Sunday, December 6, 2026 » ; abrégée : « dim. 6 déc. 2026 » / « Sun, Dec 6, 2026 ». */
    public static function date(?CarbonInterface $at, bool $weekday = true, bool $short = false, bool $year = true): string
    {
        if (! $at) {
            return '';
        }
        [$d, $m] = $short ? ['ddd', 'MMM'] : ['dddd', 'MMMM'];
        // « mardi 22 décembre 2026 », « Tuesday, December 22, 2026 », « martes, 22 de diciembre de 2026 », « الثلاثاء 22 ديسمبر 2026 ».
        $format = match (app()->getLocale()) {
            'en' => ($weekday ? $d.', ' : '').$m.' D'.($year ? ', YYYY' : ''),
            'es' => ($weekday ? $d.', ' : '').'D [de] '.$m.($year ? ' [de] YYYY' : ''),
            default => ($weekday ? $d.' ' : '').'D '.$m.($year ? ' YYYY' : ''),
        };

        return $at->locale(app()->getLocale())->isoFormat($format);
    }

    /** Montant au centime près quand il a des décimales, sans décimales sinon ; insécable avec sa devise ; « 450,50 » en français, « 450.50 » en anglais. */
    public static function money(float|string|null $amount, ?string $currency = null): string
    {
        $amount = round((float) $amount, 2);

        $en = app()->getLocale() === 'en';

        return self::ltr(number_format($amount, fmod($amount, 1) ? 2 : 0, $en ? '.' : ',', $en ? ',' : "\u{A0}")."\u{A0}".($currency ?? config('hl.currency')));
    }

    /**
     * Montants, horaires et numéros dans une langue écrite de droite à gauche : sans isolement, « 1 200 MAD » s'affiche
     * « MAD 200 1 ». Les marques d'isolement Unicode gardent l'ordre de lecture, dans une page comme dans un e-mail.
     */
    public static function ltr(string $text): string
    {
        return in_array(app()->getLocale(), config('hl.rtl_locales', []), true) ? "\u{2066}".$text."\u{2069}" : $text;
    }

    public static function duration(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes."\u{00A0}".__('ui.min');
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $m ? sprintf('%dh%02d', $h, $m) : $h.'h';
    }
}
