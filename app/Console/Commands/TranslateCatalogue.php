<?php

namespace App\Console\Commands;

use App\Domain\Catalogue\CatalogueSpanish;
use Illuminate\Console\Command;

class TranslateCatalogue extends Command
{
    protected $signature = 'hl:translate-catalogue {--spa= : identifiant d’un établissement (tous sinon)} {--dry-run : compte sans rien écrire}';

    protected $description = 'Remplit les intitulés et descriptions espagnols vides des prestations depuis le dictionnaire (ne remplace aucune traduction saisie)';

    public function handle(): int
    {
        $result = CatalogueSpanish::fill($this->option('spa') !== null ? (int) $this->option('spa') : null, (bool) $this->option('dry-run'));

        $this->info(($this->option('dry-run') ? 'À remplir : ' : 'Remplis : ').$result['filled']);
        $this->line('Sans traduction dans le dictionnaire : '.count($result['missing']));
        foreach ($result['missing'] as $text) {
            $this->line(' - '.$text);
        }

        return self::SUCCESS;
    }
}
