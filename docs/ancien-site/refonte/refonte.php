<?php

// Refonte de l'ancien site WordPress HammamLuxury : design vert profond, cuivre, crème et ivoire ; français, anglais, espagnol (arabe suspendu).
// À exécuter APRÈS harmoniser.php (--palette --exemples), UNIQUEMENT sur une copie de test
// tant que l'application au site public n'est pas autorisée par écrit.
// Usage : php refonte.php <racine WordPress> [adresse de contact]
// Le script peut être relancé sans effet supplémentaire. Rien n'est supprimé : pages retirées en brouillon, extensions désactivées.

$root = $argv[1];
$email = $argv[2] ?? (require dirname(__DIR__, 3).'/config/editeur.php')['email_public'];
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost:'.(getenv('HLPORT') ?: '8089');
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__).'/garde.php';
hl_garde_marqueur($root);
require "$root/wp-load.php";
hl_garde($root);
require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
global $wpdb;

$admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
wp_set_current_user((int) $admins[0]);

// Informations communes de l'éditeur : même source que la plateforme.
$editeur = require dirname(__DIR__, 3).'/config/editeur.php';
// Langues proposées : français, anglais, espagnol. L'arabe est suspendu (décision du 17/12/2026) : contenus/ar.php est
// conservé pour une réactivation éventuelle (l'ajouter à $proposees et le retirer de $suspendues), mais ses pages
// existantes passent en brouillon, sans suppression, et sortent des sélecteurs, des balises hreflang et du plan du site.
$proposees = ['fr', 'en', 'es'];
$suspendues = ['ar'];
$T = [];
foreach ($proposees as $l) {
    $T[$l] = require __DIR__."/contenus/$l.php";
}
foreach (get_posts(['post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => '_hl_langue', 'meta_value' => $suspendues, 'meta_compare' => 'IN']) as $p) {
    wp_update_post(['ID' => $p->ID, 'post_status' => 'draft']);
    echo "{$p->post_name} : page d'une langue suspendue passée en brouillon\n";
}

// 1. Photographies d'illustration (licence Pexels, voir photos/CREDITS.md) : importées dans la médiathèque, servies localement.
$img = [];
foreach ($T['fr']['alts'] as $key => $alt) {
    if (! is_readable(__DIR__."/photos/hammamluxury-$key.webp")) {
        fwrite(STDERR, "photo introuvable : hammamluxury-$key.webp ; rien n'a été modifié\n");
        exit(1);
    }
}
foreach ($T['fr']['alts'] as $key => $alt) {
    $title = "HammamLuxury — $key";
    $found = get_posts(['post_type' => 'attachment', 'title' => $title, 'post_status' => 'inherit', 'numberposts' => 1]);
    if ($found) {
        $id = $found[0]->ID;
    } else {
        $src = __DIR__."/photos/hammamluxury-$key.webp";
        $up = wp_upload_dir();
        wp_mkdir_p($up['path']);
        $dst = $up['path'].'/'.basename($src);
        copy($src, $dst);
        $id = wp_insert_attachment(['post_mime_type' => 'image/webp', 'post_title' => $title, 'post_status' => 'inherit'], $dst);
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $dst));
    }
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    $img[$key] = ['id' => $id, 'url' => wp_get_attachment_image_url($id, 'large'), 'full' => wp_get_attachment_url($id)];
}

// 2. Briques de mise en page.
function hl_img($key, $alt, $ratio = '4/3', $class = '')
{
    global $img;
    $i = $img[$key];
    $attrs = wp_json_encode(['id' => $i['id'], 'aspectRatio' => $ratio, 'scale' => 'cover', 'sizeSlug' => 'large', 'linkDestination' => 'none'] + ($class ? ['className' => $class] : []), JSON_UNESCAPED_SLASHES);

    return "<!-- wp:image $attrs -->\n<figure class=\"wp-block-image size-large".($class ? " $class" : '')."\"><img src=\"{$i['url']}\" alt=\"".esc_attr($alt)."\" class=\"wp-image-{$i['id']}\" style=\"aspect-ratio:$ratio;object-fit:cover\"/></figure>\n<!-- /wp:image -->";
}
function hl_h($level, $text, $class = '')
{
    $a = array_filter(['level' => $level === 2 ? null : $level, 'className' => $class ?: null]);

    return '<!-- wp:heading'.($a ? ' '.wp_json_encode($a) : '')." -->\n<h$level class=\"wp-block-heading".($class ? " $class" : '')."\">$text</h$level>\n<!-- /wp:heading -->";
}
function hl_p($text, $class = '')
{
    return '<!-- wp:paragraph'.($class ? ' {"className":"'.$class.'"}' : '')." -->\n<p".($class ? " class=\"$class\"" : '').">$text</p>\n<!-- /wp:paragraph -->";
}
function hl_btn($text, $url, $outline = false)
{
    $a = $outline ? ' {"className":"is-style-outline"}' : '';
    $c = $outline ? ' is-style-outline' : '';

    return "<!-- wp:button$a -->\n<div class=\"wp-block-button$c\"><a class=\"wp-block-button__link wp-element-button\" href=\"".esc_url($url)."\">$text</a></div>\n<!-- /wp:button -->";
}
function hl_btns(...$b)
{
    return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">".implode("\n", $b)."</div>\n<!-- /wp:buttons -->";
}
function hl_cols($cols, $class = '')
{
    $out = '<!-- wp:columns {"align":"wide"'.($class ? ',"className":"'.$class.'"' : '')."} -->\n<div class=\"wp-block-columns alignwide".($class ? " $class" : '').'">';
    foreach ($cols as $c) {
        $out .= "<!-- wp:column -->\n<div class=\"wp-block-column\">$c</div>\n<!-- /wp:column -->\n";
    }

    return $out."</div>\n<!-- /wp:columns -->";
}
function hl_section($inner, $ton = 'ivoire', $class = '')
{
    $c = trim("hl-section hl-ton-$ton $class");

    return "<!-- wp:group {\"align\":\"full\",\"className\":\"$c\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull $c\">$inner</div>\n<!-- /wp:group -->";
}
function hl_cover($key, $inner, $class = 'hl-hero')
{
    global $img;
    $i = $img[$key];
    $attrs = wp_json_encode(['url' => $i['full'], 'id' => $i['id'], 'dimRatio' => 50, 'customOverlayColor' => '#163a2f', 'isUserOverlayColor' => true, 'align' => 'full', 'className' => $class, 'layout' => ['type' => 'constrained']], JSON_UNESCAPED_SLASHES);

    return "<!-- wp:cover $attrs -->\n<div class=\"wp-block-cover alignfull $class\"><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim-50 has-background-dim\" style=\"background-color:#163a2f\"></span><img class=\"wp-block-cover__image-background wp-image-{$i['id']}\" alt=\"\" src=\"{$i['full']}\" data-object-fit=\"cover\" fetchpriority=\"high\"/><div class=\"wp-block-cover__inner-container\">$inner</div></div>\n<!-- /wp:cover -->";
}
function hl_etapes($liste)
{
    $cols = [];
    foreach ($liste as $n => [$h, $p]) {
        $cols[] = hl_p((string) ($n + 1), 'hl-num').hl_h(3, $h).hl_p($p);
    }

    return hl_cols($cols, 'hl-etapes');
}
function hl_cartes($liste, $class = 'hl-cartes')
{
    return hl_cols(array_map(fn ($c) => hl_h(3, $c[0]).hl_p($c[1]), $liste), $class);
}
function hl_legal($sections, $t, $rempl)
{
    $out = '';
    foreach ($sections as [$h, $ps]) {
        $out .= hl_h(2, $h);
        foreach ($ps as $p) {
            $p = preg_replace('/\[\[(.+?)\]\]/u', '<mark class="hl-a-completer">['.$t['a_completer'].' : $1]</mark>', strtr($p, $rempl));
            $out .= hl_p($p);
        }
    }

    return hl_section($out, 'ivoire', 'hl-legal');
}

// 3. Pages : mêmes clés dans toutes les langues proposées ; le français garde ses adresses actuelles.
$cles = ['accueil', 'apropos', 'soins', 'reservation', 'contact', 'partenaires', 'mentions', 'confidentialite', 'exemple'];
$ids = [];
foreach ($T as $l => $t) {
    $parent = 0;
    foreach ($cles as $cle) {
        $slug = $cle === 'accueil' ? ($t['prefixe'] ?: 'accueil') : $t['slugs'][$cle];
        $path = ($cle !== 'accueil' && $t['prefixe'] ? $t['prefixe'].'/' : '').$slug;
        $p = get_page_by_path($path);
        if (! $p) {
            $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_parent' => $parent, 'post_title' => $t['titres'][$cle], 'comment_status' => 'closed', 'ping_status' => 'closed']);
            update_post_meta($id, '_wp_page_template', $cle === 'accueil' ? 'no-title' : 'page-with-title');
            echo "$l/$cle : page créée\n";
        } else {
            $id = $p->ID;
            $titre = $l === 'fr' && $cle === 'accueil' ? $p->post_title : $t['titres'][$cle];
            if ($p->post_title !== $titre || $p->post_status !== 'publish') {
                wp_update_post(['ID' => $id, 'post_title' => $titre, 'post_status' => 'publish']);
            }
        }
        update_post_meta($id, '_hl_cle', $cle);
        update_post_meta($id, '_hl_langue', $l);
        $ids[$cle][$l] = $id;
        if ($cle === 'accueil' && $t['prefixe']) {
            $parent = $id;
        }
    }
}

foreach ($T as $l => $t) {
    $u = fn ($cle) => get_permalink($ids[$cle][$l]);
    $a = $t['alts'];
    $photos = ['salle-de-bain-tadelakt', 'vasque-tadelakt-laiton', 'huiles-hammam', 'plateau-rituel'];
    $cartes = fn ($ph) => hl_cols(array_map(fn ($c, $k) => hl_img($k, $a[$k], '4/5').hl_h(3, $c[0]).hl_p($c[1]), $t['cartes'], $ph), 'hl-soins');
    $rempl = ['{email}' => '<a href="mailto:'.$email.'">'.$email.'</a>', '{confidentialite}' => $u('confidentialite'),
        '{rc}' => $editeur['rc_number'], '{ice}' => $editeur['ice'], '{if}' => $editeur['tax_id'], '{siege}' => $editeur['address']];
    $pages = [];

    $pages['accueil'] = hl_cover('alcove-tadelakt-lanternes',
        hl_p($t['surtitre'], 'hl-surtitre')
        .hl_h(1, $t['slogan'], 'hl-hero-title')
        .hl_p($t['hero_p'])
        .hl_btns(hl_btn($t['cta_info'], $u('contact')), hl_btn($t['cta_comment'], $u('reservation'), true)))
        .hl_section(hl_cols([
            hl_h(2, $t['idee_h']).implode('', array_map('hl_p', $t['idee_p'])),
            hl_img('coupole-hammam-etoiles', $a['coupole-hammam-etoiles'], '4/5', 'hl-arche'),
        ], 'hl-duo'))
        .hl_section(hl_h(2, $t['soins_h'], 'hl-centre').hl_p($t['soins_p'], 'hl-centre hl-chapo').$cartes($photos), 'sable')
        .hl_section(hl_h(2, $t['exigence_h'], 'hl-centre').hl_p($t['exigence_p'], 'hl-centre hl-chapo').hl_cartes($t['exigence']))
        .hl_section(hl_h(2, $t['etapes_h'], 'hl-centre').hl_etapes($t['etapes']).hl_p($t['ouverture'], 'hl-centre hl-note'), 'sable')
        .hl_section(hl_cols([
            hl_img('bassin-terrasse', $a['bassin-terrasse'], '4/5', 'hl-arche'),
            hl_h(2, $t['pro_h']).hl_p($t['pro_p']).hl_btns(hl_btn($t['pro_btn'], $u('partenaires'))),
        ], 'hl-duo'), 'vert');

    $pages['apropos'] = hl_section(hl_cols([
        hl_h(2, $t['mission_h']).implode('', array_map('hl_p', $t['mission_p'])),
        hl_img('couloir-lanternes', $a['couloir-lanternes'], '4/5', 'hl-arche'),
    ], 'hl-duo'))
        .hl_section(hl_h(2, $t['engagements_h'], 'hl-centre').hl_cartes($t['engagements']), 'sable')
        .hl_section(hl_h(2, $t['qui_h']).hl_p(sprintf($t['qui_p'], $u('mentions'))).hl_btns(hl_btn($t['cta_ecrire'], $u('contact'))), 'ivoire', 'hl-etroit');

    $pages['soins'] = hl_section(hl_h(2, $t['soins_h'], 'hl-centre').hl_p($t['soins_p'], 'hl-centre hl-chapo').$cartes($photos))
        .hl_section(hl_h(2, $t['etapes_h'], 'hl-centre').hl_etapes($t['etapes']).hl_p($t['ouverture'], 'hl-centre hl-note').hl_btns(hl_btn($t['cta_info'], $u('contact'))), 'sable', 'hl-btn-centre');

    $pages['reservation'] = hl_section(hl_cols([
        hl_h(2, $t['resa_h']).hl_p($t['resa_p']).hl_btns(hl_btn($t['cta_info'], $u('contact'))),
        hl_img('the-bord-bassin', $a['the-bord-bassin'], '4/5', 'hl-arche'),
    ], 'hl-duo'))
        .hl_section(hl_h(2, $t['resa_etapes_h'], 'hl-centre').hl_etapes($t['etapes']), 'sable');

    $pages['contact'] = hl_section(hl_cols([
        hl_h(2, $t['contact_h']).hl_p($t['contact_p'])
        .hl_p('<strong>'.$t['contact_email'].' :</strong> <a href="mailto:'.$email.'">'.$email.'</a>')
        .hl_p($t['contact_lieu'])
        .'<!-- wp:wpforms/form-selector {"formId":"44","displayTitle":false,"displayDesc":false} /-->'
        .hl_p(sprintf($t['form_note'], $u('confidentialite')), 'hl-form-note'),
        hl_img('fontaine-zellige', $a['fontaine-zellige'], '4/5', 'hl-arche'),
    ], 'hl-duo'));

    $mailto = 'mailto:'.$email.'?subject='.rawurlencode($t['p_sujet']);
    $liste = fn ($items, $class = 'hl-liste') => '<!-- wp:list {"className":"'.$class.'"} -->'."\n".'<ul class="wp-block-list '.$class.'">'.implode('', array_map(fn ($x) => "<!-- wp:list-item -->\n<li>$x</li>\n<!-- /wp:list-item -->", $items))."</ul>\n<!-- /wp:list -->";
    $faq = implode('', array_map(fn ($q) => "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$q[0]}</summary>".hl_p($q[1])."</details>\n<!-- /wp:details -->", $t['p_faq']));
    $pages['partenaires'] = hl_cover('bassin-riad-marrakech',
        hl_h(2, $t['p_hero_h'], 'hl-hero-title').hl_p($t['p_hero_p']).hl_btns(hl_btn($t['p_hero_btn'], $mailto)), 'hl-hero hl-hero-pro')
        .hl_section(hl_h(2, $t['p_pourquoi_h'], 'hl-centre').hl_cartes(array_slice($t['p_pourquoi'], 0, 3)).hl_cartes(array_slice($t['p_pourquoi'], 3)))
        .hl_section(hl_h(2, $t['p_quotidien_h'], 'hl-centre').hl_cartes(array_slice($t['p_quotidien'], 0, 2), 'hl-cartes hl-cartes-2').hl_cartes(array_slice($t['p_quotidien'], 2), 'hl-cartes hl-cartes-2'), 'sable')
        .hl_section(hl_h(2, $t['p_fiche_h'], 'hl-centre').hl_cartes($t['p_fiche']))
        .hl_section(hl_cols([
            hl_h(2, $t['p_garde_h']).$liste($t['p_garde']),
            hl_img('bassin-patio-lanternes', $a['bassin-patio-lanternes'], '4/5', 'hl-arche'),
        ], 'hl-duo'), 'sable')
        .hl_section(hl_h(2, $t['p_etapes_h'], 'hl-centre').hl_etapes($t['p_etapes']))
        .hl_section(hl_cols([
            hl_h(2, $t['p_besoin_h']).$liste($t['p_besoin']),
            hl_h(2, $t['p_non_h']).$liste($t['p_non'], 'hl-liste hl-liste-non'),
        ], 'hl-deux'), 'sable')
        .hl_section(hl_h(2, $t['p_faq_h'], 'hl-centre').$faq, 'ivoire', 'hl-etroit')
        .hl_section(hl_h(2, $t['p_cta_h'], 'hl-centre').hl_p($t['p_cta_p'], 'hl-centre hl-chapo').hl_btns(hl_btn($t['p_hero_btn'], $mailto), hl_btn($email, 'mailto:'.$email, true)), 'vert', 'hl-btn-centre');

    // Fiche de démonstration : établissement fictif, hors menu, hors plan du site, jamais indexée (voir l'extension indispensable).
    $d = $t['demo'];
    $e = 'esc_html';
    $ph = fn ($k, $cl = '') => '<img'.($cl ? ' class="'.$cl.'"' : '').' src="'.esc_url($img[$k]['url']).'" alt="'.esc_attr($a[$k]).'" loading="lazy" decoding="async"/>';
    $fiche = '<div class="hl-fiche">'
        .'<p class="hl-fiche-avis" role="note">'.$e($d['avis']).'</p>'
        .'<div class="hl-fiche-galerie">'.$ph('cour-zellige-fes', 'hl-fiche-une').$ph('arches-zellige').$ph('vasque-tadelakt-laiton').'</div>'
        .'<p class="hl-fiche-legende">'.$e($d['photos_note']).'</p>'
        .'<div class="hl-fiche-tete"><h2>'.$e($d['nom']).'</h2><p class="hl-fiche-lieu">'.$e($d['type']).' · '.$e($d['lieu']).'</p><ul class="hl-fiche-puces">'.implode('', array_map(fn ($x) => '<li>'.$e($x).'</li>', $d['puces'])).'</ul></div>'
        .'<div class="hl-fiche-corps"><div>'
        .'<h3>'.$e($d['pres_h']).'</h3><p>'.$e($d['pres_p']).'</p>'
        .'<h3>'.$e($d['soins_h']).'</h3><p class="hl-fiche-legende">'.$e($d['soins_note']).'</p><ul class="hl-fiche-soins">'
        .implode('', array_map(fn ($x) => '<li><div><strong>'.$e($x[0]).'</strong><span>'.$e($x[1]).'</span><p>'.$e($x[2]).'</p></div><div class="hl-fiche-prix"><b>'.$e($d['tarif']).'</b><span class="hl-fiche-bouton" aria-disabled="true" title="'.esc_attr($d['bouton_note']).'">'.$e($d['bouton']).'</span></div></li>', $d['soins'])).'</ul>'
        .'</div><aside>'
        .'<h3>'.$e($d['horaires_h']).'</h3><dl>'.implode('', array_map(fn ($x) => '<div><dt>'.$e($x[0]).'</dt><dd>'.$e($x[1]).'</dd></div>', $d['horaires'])).'</dl>'
        .'<h3>'.$e($d['pratique_h']).'</h3><ul>'.implode('', array_map(fn ($x) => '<li>'.$e($x).'</li>', $d['pratique'])).'</ul>'
        .'<h3>'.$e($d['annul_h']).'</h3><p>'.$e($d['annul_p']).'</p>'
        .'</aside></div></div>';
    $pages['exemple'] = hl_section(hl_p($d['intro'], 'hl-centre hl-chapo'), 'ivoire', 'hl-etroit')
        .hl_section("<!-- wp:html -->\n$fiche\n<!-- /wp:html -->", 'ivoire', 'hl-fiche-section')
        .hl_section(hl_h(2, $d['suite_h'], 'hl-centre').hl_etapes($d['suite']), 'sable')
        .hl_section(hl_h(2, $d['cta_h'], 'hl-centre').hl_p($d['cta_p'], 'hl-centre hl-chapo').hl_btns(hl_btn($t['p_hero_btn'], $mailto), hl_btn($t['titres']['partenaires'], $u('partenaires'), true)), 'vert', 'hl-btn-centre');

    $pages['mentions'] = hl_legal($t['mentions'], $t, $rempl);
    $pages['confidentialite'] = hl_legal($t['confidentialite'], $t, $rempl);

    foreach ($pages as $cle => $content) {
        if (get_post($ids[$cle][$l])->post_content !== $content) {
            wp_update_post(['ID' => $ids[$cle][$l], 'post_content' => wp_slash($content)]);
            echo "$l/$cle : contenu remplacé (révision conservée)\n";
        }
    }

    // Fiche de démonstration protégée par mot de passe (fonction native de WordPress, cookie de dix jours).
    // HL_DEMO_PASSWORD absent : rien ne change ; vide : protection retirée. Le mot de passe n'est jamais écrit dans le dépôt.
    $mdp = getenv('HL_DEMO_PASSWORD');
    if ($mdp !== false && get_post($ids['exemple'][$l])->post_password !== $mdp) {
        wp_update_post(['ID' => $ids['exemple'][$l], 'post_password' => wp_slash($mdp)]);
        echo "$l/exemple : ".($mdp === '' ? 'protection par mot de passe retirée' : 'protégée par mot de passe')."\n";
    }
}

// 4. Faux témoignages : la page reste en brouillon (restaurable).
$tm = get_page_by_path('temoignages');
if ($tm && $tm->post_status === 'publish') {
    wp_update_post(['ID' => $tm->ID, 'post_status' => 'draft']);
    echo "temoignages : brouillon\n";
}

// 5. Un menu par langue.
$menus = [];
foreach ($T as $l => $t) {
    $name = 'site-navigation'.($l === 'fr' ? '' : "-$l");
    $nav = get_posts(['post_type' => 'wp_navigation', 'name' => $name, 'post_status' => 'publish', 'numberposts' => 1]);
    $links = '';
    foreach (['soins', 'reservation', 'apropos', 'partenaires', 'contact'] as $cle) {
        $links .= '<!-- wp:navigation-link '.wp_json_encode(['label' => $t['titres'][$cle], 'id' => $ids[$cle][$l], 'type' => 'page', 'url' => get_permalink($ids[$cle][$l]), 'kind' => 'post-type', 'isTopLevelLink' => true], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)." /-->\n";
    }
    if (! $nav) {
        $menus[$l] = wp_insert_post(['post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_name' => $name, 'post_title' => "Menu $l", 'post_content' => wp_slash($links)]);
    } else {
        $menus[$l] = $nav[0]->ID;
        if ($nav[0]->post_content !== $links) {
            wp_update_post(['ID' => $nav[0]->ID, 'post_content' => wp_slash($links)]);
        }
    }
}

// 6. En-tête (logo de la plateforme, menu, langues), pied de page, bandeau de titre.
$parts = [
    'header' => '<!-- wp:group {"align":"full","className":"hl-entete","layout":{"type":"constrained"}} -->'."\n".'<div class="wp-block-group alignfull hl-entete"><!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->'."\n".'<div class="wp-block-group alignwide"><!-- wp:shortcode -->'."\n".'[hl_logo]'."\n".'<!-- /wp:shortcode -->'."\n"
        .'<!-- wp:group {"className":"hl-entete-droite","layout":{"type":"flex","flexWrap":"nowrap"}} -->'."\n".'<div class="wp-block-group hl-entete-droite"><!-- wp:navigation {"icon":"menu","overlayBackgroundColor":"background","overlayTextColor":"foreground","layout":{"type":"flex","setCascadingProperties":true,"justifyContent":"right"},"ref":'.$menus['fr'].'} /-->'."\n".'<!-- wp:shortcode -->'."\n".'[hl_langues]'."\n".'<!-- /wp:shortcode -->'."\n".'<!-- wp:shortcode -->'."\n".'[hl_langues menu="1"]'."\n".'<!-- /wp:shortcode --></div>'."\n".'<!-- /wp:group --></div>'."\n".'<!-- /wp:group --></div>'."\n".'<!-- /wp:group -->',
    'footer' => '<!-- wp:shortcode -->'."\n".'[hl_pied]'."\n".'<!-- /wp:shortcode -->',
];
foreach ($parts as $name => $content) {
    $tp = get_posts(['post_type' => 'wp_template_part', 'name' => $name, 'post_status' => 'publish', 'numberposts' => 1]);
    if ($tp && $tp[0]->post_content !== $content) {
        wp_update_post(['ID' => $tp[0]->ID, 'post_content' => wp_slash($content)]);
        echo "$name : reconstruit\n";
    }
}
$tpl = get_posts(['post_type' => 'wp_template', 'name' => 'page-with-title', 'post_status' => 'publish', 'numberposts' => 1]);
if ($tpl) {
    $band = '<!-- wp:group {"align":"full","className":"hl-page-title","layout":{"type":"constrained"}} -->'."\n"
        .'<div class="wp-block-group alignfull hl-page-title"><!-- wp:post-title {"level":1,"align":"wide"} /--></div>'."\n".'<!-- /wp:group -->';
    $new = preg_replace('/<!-- wp:cover .*?<!-- \/wp:cover -->|<!-- wp:group \{[^}]*"hl-page-title".*?<!-- \/wp:group -->/s', $band, $tpl[0]->post_content, 1);
    if ($new !== $tpl[0]->post_content) {
        wp_update_post(['ID' => $tpl[0]->ID, 'post_content' => wp_slash($new)]);
        echo "bandeau de titre : reconstruit\n";
    }
}

// 7. Couleurs et mise en forme : fonds ivoire et sable, vert profond pour le texte et les sections fortes, cuivre en accent.
$css = file_get_contents(__DIR__.'/style.css');
$styles = get_posts(['post_type' => 'wp_global_styles', 'post_status' => 'publish', 'numberposts' => 1]);
$json = json_decode($styles[0]->post_content, true);
$palette = ['background' => '#fbf8f2', 'foreground' => '#1f4d3f', 'primary' => '#c4753b', 'secondary' => '#e9b07e', 'tertiary' => '#efe6d6', 'foreground-alt' => '#35423c'];
foreach ($json['settings']['color']['palette']['theme'] as &$c) {
    $c['color'] = $palette[$c['slug']] ?? $c['color'];
}
unset($c);
$json['settings']['custom']['elements']['button'] = ['color' => ['background' => '#1f4d3f', 'text' => '#fbf8f2'], ':hover' => ['color' => ['background' => '#163a2f', 'text' => '#fbf8f2']], ':focus' => ['color' => ['background' => '#163a2f', 'text' => '#fbf8f2']]];
$json['styles']['css'] = $css;
$new = wp_json_encode($json, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($new !== $styles[0]->post_content) {
    $wpdb->update($wpdb->posts, ['post_content' => $new], ['ID' => $styles[0]->ID]);
    clean_post_cache($styles[0]->ID);
    wp_clean_theme_json_cache();
    echo "mise en forme : appliquée\n";
}

// 8. Référencement : description de chaque page dans sa langue, image de partage.
$table = $wpdb->prefix.'aioseo_posts';
foreach ($T as $l => $t) {
    foreach ($t['meta'] as $cle => $d) {
        $seo = ['description' => $d, 'og_image_type' => 'custom_image', 'og_image_custom_url' => $img['alcove-tadelakt-lanternes']['full']];
        if ($cle === 'accueil') {
            $seo['title'] = 'HammamLuxury — '.$t['slogan'];
        }
        if ($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE post_id=%d", $ids[$cle][$l]))) {
            $wpdb->update($table, $seo, ['post_id' => $ids[$cle][$l]]);
        } else {
            $wpdb->insert($table, $seo + ['post_id' => $ids[$cle][$l], 'created' => current_time('mysql', true), 'updated' => current_time('mysql', true)]);
        }
    }
}

// 9. Réglages lus par l'extension indispensable (langues, pied de page, redirections), puis installation de celle-ci.
$langues = [];
foreach ($T as $l => $t) {
    $langues[$l] = array_intersect_key($t, array_flip(['nom', 'dir', 'slogan', 'titres', 'menu_partenaires', 'form', 'form_err', 'annonce', 'annonce_lien', 'langues', 'pied_illustration', 'pied_decouvrir', 'pied_pro', 'pied_infos', 'pied_editeur']));
}
update_option('hl_site', ['langues' => $langues, 'suspendues' => $suspendues, 'pages' => $ids, 'menus' => $menus, 'email' => $email, 'redirections' => ['temoignages', 'hello-world', 'sample-page']], true);
wp_mkdir_p(WPMU_PLUGIN_DIR.'/hammamluxury');
foreach (['hammamluxury-site.php', 'hammamluxury/logo-hammamluxury.svg', 'hammamluxury/logo-hammamluxury-dark.svg'] as $f) {
    copy(__DIR__."/mu-plugins/$f", WPMU_PLUGIN_DIR."/$f");
}

// Formulaire de contact : les messages arrivent à l'adresse affichée sur le site (réponse vers l'expéditeur).
$form = get_post(44);
if ($form && $form->post_type === 'wpforms') {
    $fd = json_decode($form->post_content, true);
    $expediteur = 'no-reply@'.substr(strrchr($email, '@'), 1);
    $notif = $fd['settings']['notifications'][1] ?? [];
    if (is_array($fd) && (($notif['email'] ?? '') !== $email || ($notif['sender_address'] ?? '') !== $expediteur)) {
        $fd['settings']['notifications'][1]['email'] = $email;
        // Expéditeur automatique : jamais l'adresse d'administration.
        $fd['settings']['notifications'][1]['sender_address'] = $expediteur;
        wp_update_post(['ID' => 44, 'post_content' => wp_slash(wp_json_encode($fd))]);
        echo "formulaire : destinataire $email, expéditeur $expediteur\n";
    }
}

// 10. Sécurité : commentaires fermés partout.
update_option('default_comment_status', 'closed');
update_option('default_ping_status', 'closed');
$wpdb->query("UPDATE {$wpdb->posts} SET comment_status='closed', ping_status='closed' WHERE comment_status='open' OR ping_status='open'");

// 11. Extensions : désactivation (aucune suppression, données conservées, réactivation possible).
$off = [
    'bookly-responsive-appointment-booking-tool/main.php',
    'simplybook/simplybook.php',
    'akismet/akismet.php',
    'elementor/elementor.php',
    'extendify/extendify.php',
    'nc-extendify-lc/nc-extendify-lc.php',
    'translatepress-multilingual/index.php',
];
foreach ($off as $plugin) {
    if (is_plugin_active($plugin)) {
        deactivate_plugins($plugin, true);
        echo "désactivée : $plugin\n";
    }
}

// Tâches planifiées des extensions désactivées (recréées automatiquement à la réactivation).
foreach (['bookly_daily_routine', 'bookly_hourly_routine', 'simplybook_daily', 'elementor/tracker/send_event', 'extendify_insights', 'extendify_update_domains_cache', 'trp_machine_translation_lock_cleanup', 'trp_plugin_optin_sync'] as $hook) {
    wp_clear_scheduled_hook($hook);
}

wp_cache_flush();
echo "terminé\n";
