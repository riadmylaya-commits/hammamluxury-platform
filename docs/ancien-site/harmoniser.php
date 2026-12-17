<?php

// Harmonisation HammamLuxury de l'ancien site WordPress.
// À exécuter UNIQUEMENT sur une copie de test tant que l'application au site public n'est pas autorisée par écrit.
// Usage : php harmoniser.php <racine WordPress> <dossier des fichiers du logo> [--palette] [--exemples] [--mentions=<fichier.html>]
// Le nom, le slogan, le logo et l'icône sont toujours appliqués ; les options n'ajoutent que le reste.
// Le script peut être relancé sans effet supplémentaire.

$root = $argv[1];
$logos = $argv[2];
$options = array_slice($argv, 3);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost:8089';
$_SERVER['REQUEST_URI'] = '/';
require __DIR__.'/garde.php';
hl_garde_marqueur($root);
require "$root/wp-load.php";
hl_garde($root);
require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/file.php';
global $wpdb;

// Elementor recopie le titre du site dans son kit et exige un administrateur connecté.
$admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
wp_set_current_user((int) $admins[0]);

$old = 'Hammam Luxury';
$new = 'HammamLuxury';
$slogan = 'Réservez les plus beaux hammams et spas du Maroc';

// 1. Nom et slogan.
update_option('blogname', $new);
update_option('blogdescription', $slogan);
update_option('bookly_email_sender_name', $new);
$sb = get_option('simplybook_options');
if (is_array($sb) && ($sb['company_name'] ?? '') === $old) {
    $sb['company_name'] = $new;
    update_option('simplybook_options', $sb);
}
$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}bookly_services SET title=%s WHERE title=%s", $new, $old));
$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}bookly_staff SET full_name=%s WHERE full_name=%s", $new, $old));

// 2. Pages publiées : texte seul ; identifiants, adresses, dates et révisions inchangés.
$ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_status='publish' AND post_type='page' AND post_content LIKE '%Hammam Luxury%'");
foreach ($ids as $id) {
    $wpdb->query($wpdb->prepare("UPDATE {$wpdb->posts} SET post_content=REPLACE(post_content,%s,%s) WHERE ID=%d", $old, $new, $id));
    clean_post_cache($id);
    echo "page $id : nom corrigé\n";
}

// 3. En-tête : le thème forçait les capitales ; la casse exacte de la marque est rétablie.
$header = get_posts(['post_type' => 'wp_template_part', 'name' => 'header', 'post_status' => 'publish', 'numberposts' => 1]);
if ($header && str_contains($header[0]->post_content, '"textTransform":"uppercase"')) {
    $content = str_replace('{"style":{"typography":{"textTransform":"uppercase"}},"fontSize":"medium"}', '{"fontSize":"medium"}', $header[0]->post_content);
    $wpdb->update($wpdb->posts, ['post_content' => $content], ['ID' => $header[0]->ID]);
    clean_post_cache($header[0]->ID);
    echo "en-tête : capitales forcées retirées\n";
}

// 4. Logo et icône (l'ancien fichier du logo est conservé dans la médiathèque).
function hl_attach($src, $name, $title)
{
    $existing = get_posts(['post_type' => 'attachment', 'title' => $title, 'post_status' => 'inherit', 'numberposts' => 1]);
    if ($existing) {
        return $existing[0]->ID;
    }
    $up = wp_upload_dir();
    wp_mkdir_p($up['path']);
    $dst = $up['path'].'/'.$name;
    copy($src, $dst);
    $id = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_title' => $title, 'post_status' => 'inherit'], $dst);
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $dst));
    update_post_meta($id, '_wp_attachment_image_alt', 'HammamLuxury');

    return $id;
}
$logo = hl_attach("$logos/symbole-fond-fonce.png", 'hammamluxury-symbole.png', 'HammamLuxury — symbole');
update_option('site_logo', $logo);
$icon = hl_attach("$logos/icone-carree-512.png", 'hammamluxury-icone.png', 'HammamLuxury — icône');
update_option('site_icon', $icon);
echo "logo $logo, icône $icon\n";

// 5. llms.txt.
$llms = "$root/llms.txt";
if (is_file($llms)) {
    file_put_contents($llms, str_replace($old, $new, file_get_contents($llms)));
}

// 6. Proposition n° 2 : couleurs officielles (vert profond, cuivre clair pour fond foncé, crème).
if (in_array('--palette', $options, true)) {
    $map = ['#371025' => '#1f4d3f', '#2a0400' => '#163a2f', '#fe8578' => '#e9b07e', '#f4e0d9' => '#f7f2ea'];
    $styles = get_posts(['post_type' => 'wp_global_styles', 'post_status' => 'publish', 'numberposts' => 1]);
    $content = str_ireplace(array_keys($map), array_values($map), $styles[0]->post_content);
    $wpdb->update($wpdb->posts, ['post_content' => $content], ['ID' => $styles[0]->ID]);
    clean_post_cache($styles[0]->ID);
    wp_clean_theme_json_cache();
    echo "palette : vert profond et cuivre\n";
}

// 7. Contenus d'exemple : mise à la corbeille (restaurable), commentaires indésirables compris.
if (in_array('--exemples', $options, true)) {
    foreach (['post' => 'hello-world', 'page' => 'sample-page'] as $type => $slug) {
        $p = get_page_by_path($slug, OBJECT, $type);
        if ($p && $p->post_status === 'publish') {
            wp_trash_post($p->ID);
            echo "$slug : à la corbeille\n";
        }
    }
}

// 8. Mentions légales : le contenu de la page est remplacé, son adresse est inchangée.
foreach ($options as $o) {
    if (str_starts_with($o, '--mentions=')) {
        $html = is_readable(substr($o, 11)) ? trim((string) file_get_contents(substr($o, 11))) : '';
        $p = get_page_by_path('mentions-legales');
        if ($html === '' || ! $p) {
            fwrite(STDERR, "mentions légales : fichier illisible ou vide, ou page introuvable ; page inchangée\n");
            exit(1);
        }
        wp_update_post(['ID' => $p->ID, 'post_content' => $html]);
        echo "mentions légales : remplacées (révision conservée)\n";
    }
}

wp_cache_flush();
