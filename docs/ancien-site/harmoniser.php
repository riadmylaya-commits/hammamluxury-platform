<?php

// Harmonisation HammamLuxury — à exécuter UNIQUEMENT sur la copie de test.
// Usage : php harmoniser.php <racine WordPress> <dossier des fichiers du logo>
[$_, $root, $logos] = $argv;
$_SERVER['HTTP_HOST'] = 'localhost:8089';
$_SERVER['REQUEST_URI'] = '/';
require "$root/wp-load.php";
require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/file.php';
global $wpdb;
$old = 'Hammam Luxury';
$new = 'HammamLuxury';

update_option('blogname', $new);
update_option('bookly_email_sender_name', $new);
$sb = get_option('simplybook_options');
if (is_array($sb) && ($sb['company_name'] ?? '') === $old) {
    $sb['company_name'] = $new;
    update_option('simplybook_options', $sb);
}
$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}bookly_services SET title=%s WHERE title=%s", $new, $old));
$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}bookly_staff SET full_name=%s WHERE full_name=%s", $new, $old));

// Pages publiées : texte seul ; identifiants, slugs, dates et révisions inchangés.
$ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_status='publish' AND post_type='page' AND post_content LIKE '%Hammam Luxury%'");
foreach ($ids as $id) {
    $n = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->posts} SET post_content=REPLACE(post_content,%s,%s) WHERE ID=%d", $old, $new, $id));
    clean_post_cache($id);
    echo "page $id modifiée\n";
}

function hl_attach($src, $name, $title)
{
    $up = wp_upload_dir();
    $dst = $up['path'].'/'.$name;
    if (! is_dir($up['path'])) {
        wp_mkdir_p($up['path']);
    }
    copy($src, $dst);
    $id = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_title' => $title, 'post_status' => 'inherit'], $dst);
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $dst));
    update_post_meta($id, '_wp_attachment_image_alt', 'HammamLuxury');

    return $id;
}
$logo = hl_attach("$logos/symbole-fond-fonce.png", 'hammamluxury-symbole.png', 'HammamLuxury — symbole');
update_option('site_logo', $logo);           // ancien fichier conservé (pièce jointe 15)
$icon = hl_attach("$logos/icone-carree-512.png", 'hammamluxury-icone.png', 'HammamLuxury — icône');
update_option('site_icon', $icon);

$llms = "$root/llms.txt";
if (is_file($llms)) {
    file_put_contents($llms, str_replace($old, $new, file_get_contents($llms)));
}
echo "logo $logo, icône $icon\n";
