<?php

namespace App\Domain\Catalogue;

use Illuminate\Support\Facades\DB;

/**
 * Remplit les champs espagnols vides des prestations à partir du dictionnaire database/data/catalogue-es.php
 * (texte français → texte espagnol). Ne remplace jamais une traduction déjà saisie ; rejouable sans effet.
 */
class CatalogueSpanish
{
    private const FIELDS = [
        'treatments' => ['name_fr' => 'name_es', 'description_fr' => 'description_es', 'conditions_fr' => 'conditions_es'],
        'extras' => ['name_fr' => 'name_es'],
        'treatment_steps' => ['label' => 'label_es'],
        'resource_types' => ['name_fr' => 'name_es'],
    ];

    /** @return array<string, string> */
    public static function dictionary(): array
    {
        $entries = [];
        foreach (require database_path('data/catalogue-es.php') as $fr => $es) {
            $entries[self::key($fr)] = $es;
        }

        return $entries;
    }

    /**
     * @return array{filled: int, missing: list<string>}
     */
    public static function fill(?int $spaId = null, bool $dryRun = false): array
    {
        $dictionary = self::dictionary();
        $filled = 0;
        $missing = [];

        foreach (self::FIELDS as $table => $fields) {
            foreach ($fields as $source => $target) {
                $rows = DB::table($table)
                    ->when($spaId !== null, fn ($q) => $table === 'treatment_steps'
                        ? $q->whereIn('treatment_id', DB::table('treatments')->where('spa_id', $spaId)->select('id'))
                        : $q->where('spa_id', $spaId))
                    ->whereNotNull($source)->where($source, '!=', '')
                    ->where(fn ($q) => $q->whereNull($target)->orWhere($target, ''))
                    ->get(['id', $source]);

                foreach ($rows as $row) {
                    $es = $dictionary[self::key($row->{$source})] ?? null;
                    if ($es === null) {
                        $missing[] = $row->{$source};

                        continue;
                    }
                    // La condition est reposée à l'écriture : un texte saisi entre-temps n'est pas remplacé.
                    $filled += $dryRun ? 1 : DB::table($table)->where('id', $row->id)
                        ->where(fn ($q) => $q->whereNull($target)->orWhere($target, ''))
                        ->update([$target => $es]);
                }
            }
        }

        return ['filled' => $filled, 'missing' => array_values(array_unique($missing))];
    }

    public static function key(string $text): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', str_replace('’', "'", $text))));
    }
}
