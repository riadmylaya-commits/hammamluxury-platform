<?php

// Refonte de contenu de l'ancien site WordPress HammamLuxury (proposition 2).
// À exécuter APRÈS harmoniser.php (--palette --exemples --mentions=...), UNIQUEMENT sur une copie de test
// tant que l'application au site public n'est pas autorisée par écrit.
// Usage : php refonte.php <racine WordPress> <dossier des photos> [adresse de contact]
// Le script peut être relancé sans effet supplémentaire. Rien n'est supprimé : pages retirées en brouillon, extensions désactivées.

$root = $argv[1];
$photos = $argv[2];
$email = $argv[3] ?? 'contact@hammamluxury.com';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost:8089';
$_SERVER['REQUEST_URI'] = '/';
require "$root/wp-load.php";
require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
global $wpdb;

$admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
wp_set_current_user((int) $admins[0]);

// 1. Photographies (licence Pexels, voir photos/CREDITS.md) : importées dans la médiathèque, servies localement.
$alts = [
    'bassin-riad-marrakech' => 'Bassin intérieur d\'un riad de Marrakech, éclairé par des lanternes',
    'coupole-hammam-etoiles' => 'Coupole d\'un hammam percée d\'ouvertures en étoile',
    'salle-de-bain-tadelakt' => 'Salle d\'eau en tadelakt avec vasque en pierre et appliques',
    'huiles-hammam' => 'Flacons d\'huiles posés sur le rebord d\'un hammam',
    'patio-bassin-zellige' => 'Patio de riad avec bassin en zellige vert et jarres',
    'the-bord-bassin' => 'Service à thé marocain au bord d\'un bassin en zellige',
    'couloir-lanternes' => 'Couloir voûté éclairé par des lanternes marocaines',
    'fontaine-zellige' => 'Fontaine murale en zellige sous un arc outrepassé',
    'douche-tadelakt' => 'Douche en tadelakt dans un spa de Marrakech',
];
$img = [];
foreach ($alts as $key => $alt) {
    $title = "HammamLuxury — $key";
    $found = get_posts(['post_type' => 'attachment', 'title' => $title, 'post_status' => 'inherit', 'numberposts' => 1]);
    if ($found) {
        $id = $found[0]->ID;
    } else {
        $src = "$photos/hammamluxury-$key.webp";
        if (! is_readable($src)) {
            fwrite(STDERR, "photo introuvable : $src ; rien n'a été modifié\n");
            exit(1);
        }
        $up = wp_upload_dir();
        wp_mkdir_p($up['path']);
        $dst = $up['path'].'/'.basename($src);
        copy($src, $dst);
        $id = wp_insert_attachment(['post_mime_type' => 'image/webp', 'post_title' => $title, 'post_status' => 'inherit'], $dst);
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $dst));
    }
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    $img[$key] = ['id' => $id, 'url' => wp_get_attachment_image_url($id, 'large'), 'full' => wp_get_attachment_url($id), 'alt' => $alt];
}

function hl_img($i, $ratio = '4/3')
{
    $attrs = wp_json_encode(['id' => $i['id'], 'aspectRatio' => $ratio, 'scale' => 'cover', 'sizeSlug' => 'large', 'linkDestination' => 'none', 'style' => ['border' => ['radius' => '1rem']]], JSON_UNESCAPED_SLASHES);

    return "<!-- wp:image $attrs -->\n<figure class=\"wp-block-image size-large has-custom-border\"><img src=\"{$i['url']}\" alt=\"".esc_attr($i['alt'])."\" class=\"wp-image-{$i['id']}\" style=\"border-radius:1rem;aspect-ratio:$ratio;object-fit:cover\"/></figure>\n<!-- /wp:image -->";
}
function hl_h($level, $text)
{
    $a = $level === 2 ? '' : ' {"level":'.$level.'}';

    return "<!-- wp:heading$a -->\n<h$level class=\"wp-block-heading\">$text</h$level>\n<!-- /wp:heading -->";
}
function hl_p($text)
{
    return "<!-- wp:paragraph -->\n<p>$text</p>\n<!-- /wp:paragraph -->";
}
function hl_btn($text, $url, $outline = false)
{
    $a = $outline ? ' {"className":"is-style-outline"}' : '';
    $c = $outline ? ' is-style-outline' : '';

    return "<!-- wp:button$a -->\n<div class=\"wp-block-button$c\"><a class=\"wp-block-button__link wp-element-button\" href=\"$url\">$text</a></div>\n<!-- /wp:button -->";
}
function hl_btns(...$b)
{
    return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">".implode("\n", $b)."</div>\n<!-- /wp:buttons -->";
}
function hl_cols(...$cols)
{
    $out = "<!-- wp:columns {\"align\":\"wide\",\"style\":{\"spacing\":{\"blockGap\":{\"left\":\"2rem\",\"top\":\"2rem\"}}}} -->\n<div class=\"wp-block-columns alignwide\">";
    foreach ($cols as $c) {
        $out .= "<!-- wp:column -->\n<div class=\"wp-block-column\">$c</div>\n<!-- /wp:column -->\n";
    }

    return $out."</div>\n<!-- /wp:columns -->";
}
function hl_section($inner, $alt = false)
{
    $bg = $alt ? ',"backgroundColor":"tertiary"' : '';
    $cl = $alt ? ' has-tertiary-background-color has-background' : '';

    return "<!-- wp:group {\"align\":\"full\",\"className\":\"hl-section\"$bg,\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull hl-section$cl\">$inner</div>\n<!-- /wp:group -->";
}
function hl_cover($i, $inner, $class = 'hl-hero')
{
    $attrs = wp_json_encode(['url' => $i['full'], 'id' => $i['id'], 'dimRatio' => 60, 'customOverlayColor' => '#163a2f', 'isUserOverlayColor' => true, 'align' => 'full', 'className' => $class, 'layout' => ['type' => 'constrained']], JSON_UNESCAPED_SLASHES);

    return "<!-- wp:cover $attrs -->\n<div class=\"wp-block-cover alignfull $class\"><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim-60 has-background-dim\" style=\"background-color:#163a2f\"></span><img class=\"wp-block-cover__image-background wp-image-{$i['id']}\" alt=\"\" src=\"{$i['full']}\" data-object-fit=\"cover\"/><div class=\"wp-block-cover__inner-container\">$inner</div></div>\n<!-- /wp:cover -->";
}

$contact = home_url('/contact/');
$reservation = home_url('/reservation/');
$steps = hl_cols(
    hl_h(3, '1. Choisissez').hl_p('Comparez les établissements, leurs photographies, leurs soins et leurs tarifs.'),
    hl_h(3, '2. Envoyez votre demande').hl_p('Indiquez la date, l\'heure et le nombre de personnes. La demande est gratuite.'),
    hl_h(3, '3. L\'établissement confirme').hl_p('Chaque demande est confirmée par l\'établissement lui-même, selon ses disponibilités réelles.'),
    hl_h(3, '4. Réglez sur place').hl_p('Vous payez directement l\'établissement le jour de votre soin. HammamLuxury n\'encaisse aucun paiement en ligne.')
);
$ouverture = hl_p('<strong>Les réservations en ligne ne sont pas encore ouvertes.</strong> La première sélection d\'établissements, à Marrakech, sera publiée à l\'ouverture.');

$pages = [];

$pages['accueil'] = hl_cover($img['bassin-riad-marrakech'],
    '<!-- wp:heading {"level":1,"className":"hl-hero-title"} -->'."\n".'<h1 class="wp-block-heading hl-hero-title">Réservez les plus beaux hammams et spas du Maroc</h1>'."\n".'<!-- /wp:heading -->'
    .hl_p('Une sélection d\'établissements vérifiés, d\'abord à Marrakech. Ouverture prochaine des réservations.')
    .hl_btns(hl_btn('Être informé de l\'ouverture', $contact), hl_btn('Comment ça marche', $reservation, true)))
    .hl_section(hl_cols(
        hl_h(2, 'Notre histoire')
        .hl_p('Depuis plus de dix ans, nous accompagnons des voyageurs du monde entier au Maroc. Très souvent, ils nous demandaient : « Où vivre un vrai hammam marocain ? »')
        .hl_p('À force de recommander, d\'accompagner et de réserver pour eux, nous avons compris que les meilleures expériences restent souvent cachées : dans un riad, dans une ruelle, derrière une porte discrète.')
        .hl_p('C\'est ainsi que HammamLuxury est né.'),
        hl_img($img['coupole-hammam-etoiles'], '4/5')
    ))
    .hl_section(
        hl_h(2, 'Ce que vous pourrez réserver')
        .hl_p('Les soins sont réalisés par les établissements eux-mêmes ; HammamLuxury vous aide à les trouver et à les réserver.')
        .hl_cols(
            hl_img($img['salle-de-bain-tadelakt']).hl_h(3, 'Hammam traditionnel').hl_p('Chaleur, savon noir et gommage au gant, dans la tradition marocaine.'),
            hl_img($img['huiles-hammam']).hl_h(3, 'Massages').hl_p('Massages relaxants ou toniques, souvent à l\'huile d\'argan.'),
            hl_img($img['fontaine-zellige']).hl_h(3, 'Soins et rituels').hl_p('Rhassoul, soins du visage et rituels associant plusieurs soins.')
        ), true)
    .hl_section(hl_h(2, 'Comment ça marche').$steps.$ouverture)
    .hl_section(hl_cols(
        hl_img($img['patio-bassin-zellige'], '4/5'),
        hl_h(2, 'Vous dirigez un hammam ou un spa ?')
        .hl_p('HammamLuxury présente des établissements sélectionnés et vérifiés, avec leur accord écrit. Écrivez-nous pour en savoir plus.')
        .hl_btns(hl_btn('Nous écrire', $contact))
    ), true);

$pages['a-propos'] = hl_section(hl_cols(
    hl_h(2, 'Notre mission')
    .hl_p('Simplifier l\'accès aux plus beaux hammams et spas du Maroc : des établissements choisis avec soin, présentés avec leurs vraies photographies, et une réservation simple.')
    .hl_p('HammamLuxury est une plateforme de mise en relation. Les soins sont réalisés par des établissements indépendants, seuls responsables de leurs prestations.'),
    hl_img($img['couloir-lanternes'], '4/5')
))
    .hl_section(hl_h(2, 'Nos engagements').hl_cols(
        hl_h(3, 'Des établissements vérifiés').hl_p('Chaque établissement est présenté avec son accord écrit, après vérification de ses informations.'),
        hl_h(3, 'Des photographies fidèles').hl_p('Les fiches des établissements montrent leurs propres lieux, pas des images d\'illustration.'),
        hl_h(3, 'Une confirmation humaine').hl_p('Votre demande est confirmée par l\'établissement, selon ses disponibilités réelles.'),
        hl_h(3, 'Aucun paiement en ligne').hl_p('Vous réglez directement l\'établissement, sur place.')
    ), true)
    .hl_section(hl_h(2, 'Qui sommes-nous ?')
        .hl_p('HammamLuxury est édité par la société JAUNE ET VERT SARL AU, établie à Marrakech. Les informations légales figurent dans les <a href="'.home_url('/mentions-legales/').'">mentions légales</a>.')
        .hl_btns(hl_btn('Nous écrire', $contact)));

$pages['services'] = hl_section(
    hl_h(2, 'Les soins proposés par les établissements')
    .hl_p('Voici les grandes familles de soins que vous pourrez réserver. Le détail, la durée et le tarif de chaque soin seront indiqués sur la fiche de l\'établissement.')
    .hl_cols(
        hl_img($img['salle-de-bain-tadelakt']).hl_h(3, 'Hammam traditionnel').hl_p('Bain de vapeur, savon noir et gommage au gant de kessa.'),
        hl_img($img['huiles-hammam']).hl_h(3, 'Massages').hl_p('Massages relaxants, toniques ou à l\'huile d\'argan.')
    )
    .hl_cols(
        hl_img($img['douche-tadelakt']).hl_h(3, 'Gommages et enveloppements').hl_p('Rhassoul, gommages et enveloppements du corps.'),
        hl_img($img['the-bord-bassin']).hl_h(3, 'Rituels').hl_p('Plusieurs soins réunis en un seul moment, seul ou à deux.')
    ))
    .hl_section(hl_h(2, 'Comment ça marche').$steps.$ouverture.hl_btns(hl_btn('Être informé de l\'ouverture', $contact)), true);

$pages['reservation'] = hl_section(
    hl_h(2, 'Les réservations ouvriront prochainement')
    .hl_p('La réservation en ligne n\'est pas encore disponible. Dès l\'ouverture, vous pourrez envoyer une demande en quelques minutes, sans paiement en ligne.')
    .hl_btns(hl_btn('Être informé de l\'ouverture', $contact)))
    .hl_section(hl_h(2, 'Comment se passera votre réservation').$steps, true);

$pages['contact'] = hl_section(hl_cols(
    hl_h(2, 'Écrivez-nous')
    .hl_p('Une question, une demande d\'information ou un établissement à nous présenter ? Nous répondons par e-mail.')
    .hl_p('<strong>E-mail :</strong> <a href="mailto:'.$email.'">'.$email.'</a>')
    .hl_p('HammamLuxury — Marrakech, Maroc')
    .'<!-- wp:wpforms/form-selector {"formId":"44","displayTitle":false,"displayDesc":false} /-->',
    hl_img($img['fontaine-zellige'], '4/5')
));

foreach ($pages as $slug => $content) {
    $p = get_page_by_path($slug);
    if (! $p) {
        fwrite(STDERR, "page introuvable : $slug\n");
        exit(1);
    }
    if ($p->post_content !== $content) {
        wp_update_post(['ID' => $p->ID, 'post_content' => wp_slash($content)]);
        echo "$slug : contenu remplacé (révision conservée)\n";
    }
}

$sv = get_page_by_path('services');
if ($sv->post_title !== 'Soins') {
    wp_update_post(['ID' => $sv->ID, 'post_title' => 'Soins']);
    echo "services : titre « Soins » (adresse inchangée)\n";
}

// 2. Faux témoignages : la page passe en brouillon (restaurable) et sort du menu.
$t = get_page_by_path('temoignages');
if ($t && $t->post_status === 'publish') {
    wp_update_post(['ID' => $t->ID, 'post_status' => 'draft']);
    echo "temoignages : brouillon\n";
}
$nav = get_posts(['post_type' => 'wp_navigation', 'name' => 'site-navigation', 'post_status' => 'publish', 'numberposts' => 1]);
if ($nav) {
    $links = '';
    foreach (['a-propos' => 'À propos', 'services' => 'Soins', 'reservation' => 'Réservation', 'contact' => 'Contact'] as $slug => $label) {
        $p = get_page_by_path($slug);
        $links .= '<!-- wp:navigation-link '.wp_json_encode(['label' => $label, 'id' => $p->ID, 'type' => 'page', 'url' => get_permalink($p), 'kind' => 'post-type', 'isTopLevelLink' => true], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)." /-->\n";
    }
    if ($nav[0]->post_content !== $links) {
        wp_update_post(['ID' => $nav[0]->ID, 'post_content' => wp_slash($links)]);
        echo "menu : mis à jour\n";
    }
}

// 3. Bandeau de titre des pages : aplat compact à la place de la grande image distante.
$tpl = get_posts(['post_type' => 'wp_template', 'name' => 'page-with-title', 'post_status' => 'publish', 'numberposts' => 1]);
if ($tpl && str_contains($tpl[0]->post_content, 'images.unsplash.com')) {
    $band = '<!-- wp:group {"align":"full","className":"hl-page-title","backgroundColor":"tertiary","layout":{"type":"constrained"}} -->'."\n"
        .'<div class="wp-block-group alignfull hl-page-title has-tertiary-background-color has-background"><!-- wp:post-title {"level":1,"align":"wide"} /--></div>'."\n".'<!-- /wp:group -->';
    $new = preg_replace('/<!-- wp:cover .*?<!-- \/wp:cover -->/s', $band, $tpl[0]->post_content, 1);
    wp_update_post(['ID' => $tpl[0]->ID, 'post_content' => wp_slash($new)]);
    echo "bandeau de titre : compact\n";
}

// 4. Pied de page : adresse de contact et éditeur.
$footer = get_posts(['post_type' => 'wp_template_part', 'name' => 'footer', 'post_status' => 'publish', 'numberposts' => 1]);
if ($footer) {
    $legal = "\n".'<!-- wp:paragraph {"align":"center","className":"hl-footer-legal","fontSize":"small"} -->'."\n"
        .'<p class="has-text-align-center hl-footer-legal has-small-font-size">HammamLuxury est édité par JAUNE ET VERT SARL AU, Marrakech — <a href="mailto:'.$email.'">'.$email.'</a></p>'."\n".'<!-- /wp:paragraph -->';
    $base = preg_replace('/\n<!-- wp:paragraph \{[^}]*"hl-footer-legal".*?<!-- \/wp:paragraph -->/s', '', $footer[0]->post_content);
    if ($footer[0]->post_content !== $base.$legal) {
        wp_update_post(['ID' => $footer[0]->ID, 'post_content' => wp_slash($base.$legal)]);
        echo "pied de page : complété\n";
    }
}

// 4 bis. Accessibilité : un seul titre principal par page (le nom du site n'est plus un h1 en en-tête et en pied de page).
foreach (['header', 'footer'] as $part) {
    $tp = get_posts(['post_type' => 'wp_template_part', 'name' => $part, 'post_status' => 'publish', 'numberposts' => 1]);
    if ($tp && str_contains($tp[0]->post_content, '<!-- wp:site-title {"fontSize"')) {
        wp_update_post(['ID' => $tp[0]->ID, 'post_content' => wp_slash(str_replace('<!-- wp:site-title {"fontSize"', '<!-- wp:site-title {"level":0,"fontSize"', $tp[0]->post_content))]);
        echo "$part : nom du site hors titre principal\n";
    }
}

// 5. Mise en forme : bannières plus basses sur mobile, lisibilité, bouton du formulaire aux couleurs de la marque, focus visible.
$css = <<<'CSS'
.hl-hero{min-height:68vh}.hl-hero .wp-block-cover__inner-container{max-width:46rem;margin-left:0}
.hl-hero-title{font-size:clamp(1.9rem,4.6vw,3.4rem);line-height:1.15}
.hl-section{padding:clamp(2.5rem,6vw,5rem) 1.25rem}.hl-page-title{padding:clamp(1.5rem,4vw,2.5rem) 1.25rem}
.hl-section p,.hl-hero p{font-size:1.0625rem;line-height:1.65}.hl-section p a{text-decoration:underline}
.hl-section>*{max-width:var(--wp--style--global--wide-size,1200px)!important}.hl-section h3{font-size:1.35rem;line-height:1.3}.hl-section h2{font-size:clamp(1.6rem,3.2vw,2.3rem)}
.wp-block-button.is-style-outline .wp-block-button__link{color:#f7f2ea;border-color:#f7f2ea}
div.wpforms-container-full button[type=submit].wpforms-submit{background-color:#e9b07e!important;color:#163a2f!important;font-weight:600}
div.wpforms-container-full .wpforms-form .wpforms-field-label,div.wpforms-container-full .wpforms-form .wpforms-field-sublabel{color:#f7f2ea!important}
a:focus-visible,button:focus-visible,input:focus-visible,textarea:focus-visible{outline:3px solid #e9b07e;outline-offset:2px}
@media (max-width:600px){.hl-hero{min-height:420px}.hl-section{padding:2.25rem 1.25rem}.hl-section .wp-block-image img{aspect-ratio:3/2!important}}
CSS;
$styles = get_posts(['post_type' => 'wp_global_styles', 'post_status' => 'publish', 'numberposts' => 1]);
$json = json_decode($styles[0]->post_content, true);
if (($json['styles']['css'] ?? '') !== $css) {
    $json['styles']['css'] = $css;
    $wpdb->update($wpdb->posts, ['post_content' => wp_json_encode($json, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)], ['ID' => $styles[0]->ID]);
    clean_post_cache($styles[0]->ID);
    wp_clean_theme_json_cache();
    echo "mise en forme : appliquée\n";
}

// 6. Référencement : descriptions rédigées et image de partage.
$meta = [
    'accueil' => 'HammamLuxury : une sélection d\'hammams et de spas vérifiés au Maroc, d\'abord à Marrakech. Ouverture prochaine des réservations, sans paiement en ligne.',
    'a-propos' => 'HammamLuxury met en relation les voyageurs et les plus beaux hammams et spas du Maroc. Notre mission, nos engagements, notre société.',
    'services' => 'Hammam traditionnel, massages, gommages et rituels : les soins proposés par les établissements présentés sur HammamLuxury.',
    'reservation' => 'Comment se passera votre réservation sur HammamLuxury : demande gratuite, confirmation par l\'établissement, paiement sur place.',
    'contact' => 'Contactez HammamLuxury par e-mail : questions, informations, établissements souhaitant être présentés.',
    'mentions-legales' => 'Mentions légales du site HammamLuxury, édité par JAUNE ET VERT SARL AU, Marrakech.',
];
foreach ($meta as $slug => $d) {
    $p = get_page_by_path($slug);
    $seo = ['description' => $d, 'og_image_type' => 'custom_image', 'og_image_custom_url' => $img['bassin-riad-marrakech']['full']];
    $table = $wpdb->prefix.'aioseo_posts';
    if ($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE post_id=%d", $p->ID))) {
        $wpdb->update($table, $seo, ['post_id' => $p->ID]);
    } else {
        $wpdb->insert($table, $seo + ['post_id' => $p->ID, 'created' => current_time('mysql', true), 'updated' => current_time('mysql', true)]);
    }
}

// 7. Sécurité : commentaires fermés partout.
update_option('default_comment_status', 'closed');
update_option('default_ping_status', 'closed');
$wpdb->query("UPDATE {$wpdb->posts} SET comment_status='closed', ping_status='closed' WHERE comment_status='open' OR ping_status='open'");

// 8. Extensions : désactivation (aucune suppression, données conservées, réactivation possible).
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
