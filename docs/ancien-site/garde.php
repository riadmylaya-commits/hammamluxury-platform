<?php

// Garde-fou commun à harmoniser.php et refonte.php : aucun script ne modifie un site qui n'a pas été désigné explicitement.
// La racine WordPress doit contenir un fichier « .hl-cible » d'une ligne :
//   test:<base>   copie de test ; la base réellement chargée doit porter ce nom et l'adresse du site doit être locale ;
//   reference     copie de référence du site d'origine : toujours refusée ;
//   public        site public : refusé sans HL_SITE_PUBLIC=<hôte du site>, à ne fournir qu'après accord écrit.
// hl_garde_marqueur() s'appelle AVANT wp-load.php (le chargement de WordPress peut déjà écrire, par exemple ses tâches planifiées) ;
// hl_garde() s'appelle après, avant toute modification, pour contrôler la base et l'adresse réellement chargées.

function hl_garde_marqueur(string $root): void
{
    $cible = is_readable("$root/.hl-cible") ? trim((string) file_get_contents("$root/.hl-cible")) : '';
    $motif = match (true) {
        $cible === 'reference' => 'cette copie est la référence du site d’origine',
        $cible === 'public' && ! getenv('HL_SITE_PUBLIC') => 'site public sans confirmation HL_SITE_PUBLIC=<hôte> (accord écrit requis)',
        $cible !== 'public' && ! preg_match('/^test:\S+$/', $cible) => 'fichier .hl-cible absent ou invalide dans la racine WordPress',
        // wp-config.php de la copie de test lit la base dans HLDB : une base étrangère est écartée avant tout chargement.
        $cible !== 'public' && getenv('HLDB') && getenv('HLDB') !== substr($cible, 5) => 'la base demandée (« '.getenv('HLDB').' ») n’est pas celle de cette copie de test',
        default => null,
    };
    if ($motif) {
        fwrite(STDERR, "REFUS : $motif. Rien n'a été modifié.\n");
        exit(2);
    }
}

function hl_garde(string $root): void
{
    $refus = function (string $motif): void {
        fwrite(STDERR, "REFUS : $motif. Rien n'a été modifié.\n");
        exit(2);
    };
    $cible = is_readable("$root/.hl-cible") ? trim((string) file_get_contents("$root/.hl-cible")) : '';
    $hote = (string) parse_url((string) get_option('home'), PHP_URL_HOST);
    $local = in_array($hote, ['localhost', '127.0.0.1'], true);

    if ($cible === 'reference') {
        $refus('cette copie est la référence du site d’origine');
    }
    if (str_starts_with($cible, 'test:')) {
        if (substr($cible, 5) !== DB_NAME) {
            $refus('la base chargée (« '.DB_NAME.' ») n’est pas celle de cette copie de test (« '.substr($cible, 5).' »)');
        }
        if (! $local) {
            $refus("l'adresse du site (« $hote ») n'est pas locale");
        }

        return;
    }
    if ($cible === 'public') {
        if ($local || getenv('HL_SITE_PUBLIC') !== $hote) {
            $refus('site public sans confirmation HL_SITE_PUBLIC=<hôte> (accord écrit requis)');
        }

        return;
    }
    $refus('fichier .hl-cible absent ou invalide dans la racine WordPress');
}
