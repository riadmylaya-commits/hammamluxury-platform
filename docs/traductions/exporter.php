<?php

// Exporte tous les textes (plateforme + vitrine) en JSON, pour generer-classeurs.py.
// Usage : php docs/traductions/exporter.php > textes.json   (lecture seule, aucun accès à une base ni à un site)
$racine = dirname(__DIR__, 2);
$langues = ['fr', 'en', 'es', 'ar'];
$plat = function (array $a, string $p = '') use (&$plat): array {
    $o = [];
    foreach ($a as $k => $v) {
        $id = $p === '' ? (string) $k : $p.'.'.$k;
        if (is_array($v)) {
            $o += $plat($v, $id);
        } elseif (is_string($v) || is_numeric($v)) {
            $o[$id] = (string) $v;
        }
    }

    return $o;
};
$sortie = [];
foreach ($langues as $l) {
    foreach (glob("$racine/lang/$l/*.php") as $f) {
        $nom = basename($f, '.php');
        foreach ($plat(require $f) as $id => $v) {
            $sortie["plateforme:$nom"]["$nom.$id"][$l] = $v;
        }
    }
    $json = is_file("$racine/lang/$l.json") ? json_decode(file_get_contents("$racine/lang/$l.json"), true) : [];
    foreach (json_decode(file_get_contents("$racine/lang/fr.json"), true) as $k => $_) {
        $sortie['plateforme:json'][$k][$l] = $l === 'en' ? $k : ($json[$k] ?? '');
    }
    foreach ($plat(require "$racine/docs/ancien-site/refonte/contenus/$l.php") as $id => $v) {
        $sortie['vitrine:contenus'][$id][$l] = $v;
    }
    // Pages juridiques de la plateforme : un texte par titre, paragraphe ou élément de liste.
    foreach (['faq', 'terms', 'legal', 'privacy'] as $page) {
        $f = "$racine/resources/views/pages/$l/$page.blade.php";
        if (! is_file($f)) {
            continue;
        }
        preg_match_all('#<(h[1-4]|p|li|summary|dt|dd|th|td)\b[^>]*>(.*?)</\1>#su', file_get_contents($f), $m, PREG_SET_ORDER);
        $i = 0;
        foreach ($m as $b) {
            $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($b[2]), ENT_QUOTES | ENT_HTML5)));
            if ($t !== '') {
                $sortie["plateforme:page-$page"][sprintf('pages/%s#%03d-%s', $page, ++$i, $b[1])][$l] = $t;
            }
        }
    }
}
// Formulaire d'accès de la fiche de démonstration (textes dans le module de la vitrine).
$src = file_get_contents("$racine/docs/ancien-site/refonte/mu-plugins/hammamluxury-site.php");
foreach (['t' => 'acces', 'u' => 'invitation'] as $var => $nom) {
    if (preg_match('/\$'.$var.' = (\[\s*\'fr\' => \[.*?\n    \])\[hl_lang\(\)\];/s', $src, $m)) {
        foreach (eval('return '.$m[1].';') as $l => $textes) {
            foreach ($textes as $i => $v) {
                $sortie['vitrine:acces']["fiche-demonstration.$nom.$i"][$l] = $v;
            }
        }
    }
}
echo json_encode($sortie, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
