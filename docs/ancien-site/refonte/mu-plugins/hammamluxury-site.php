<?php

/**
 * Plugin Name: HammamLuxury — langues, pied de page, redirections, en-têtes de sécurité
 * Description: Quatre langues (français, anglais, espagnol, arabe de droite à gauche) sans extension payante. Les textes viennent de l'option hl_site, écrite par refonte.php.
 */
defined('ABSPATH') || exit;

function hl_site()
{
    static $s;

    return $s ??= (array) get_option('hl_site', []);
}

function hl_lang()
{
    static $l;
    if ($l) {
        return $l;
    }
    $uri = wp_doing_ajax() ? (string) wp_get_referer() : (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $seg = strtok(trim((string) parse_url($uri, PHP_URL_PATH), '/'), '/');

    return $l = isset(hl_site()['langues'][$seg]) && $seg !== 'fr' ? $seg : 'fr';
}

function hl_t($k)
{
    return hl_site()['langues'][hl_lang()][$k] ?? '';
}

function hl_url($cle, $lang = null)
{
    $id = hl_site()['pages'][$cle][$lang ?? hl_lang()] ?? 0;

    return $id ? get_permalink($id) : home_url('/');
}

add_filter('language_attributes', fn () => 'lang="'.hl_lang().'" dir="'.(hl_t('dir') ?: 'ltr').'"');
add_filter('body_class', fn ($c) => array_merge($c, ['hl-lang-'.hl_lang()], hl_t('dir') === 'rtl' ? ['rtl'] : []));
add_filter('aioseo_og_locale', fn ($l) => ['fr' => 'fr_FR', 'en' => 'en_US', 'es' => 'es_ES', 'ar' => 'ar_AR'][hl_lang()] ?? $l);
add_filter('option_blogdescription', fn ($v) => is_admin() ? $v : (hl_t('slogan') ?: $v));

// Menu de la langue affichée.
add_filter('render_block_data', function ($b) {
    if (($b['blockName'] ?? '') === 'core/navigation' && ($ref = hl_site()['menus'][hl_lang()] ?? 0)) {
        $b['attrs']['ref'] = $ref;
    }

    return $b;
});

// Balises hreflang et image de partage par langue.
add_action('wp_head', function () {
    $cle = is_singular('page') ? get_post_meta(get_queried_object_id(), '_hl_cle', true) : '';
    if (! $cle) {
        return;
    }
    foreach (hl_site()['pages'][$cle] ?? [] as $lang => $id) {
        echo '<link rel="alternate" hreflang="'.esc_attr($lang).'" href="'.esc_url(get_permalink($id)).'" />'."\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="'.esc_url(hl_url($cle, 'fr')).'" />'."\n";
}, 2);

add_shortcode('hl_logo', function ($a) {
    $sombre = ($a['fond'] ?? '') === 'sombre';

    return '<a class="hl-logo" href="'.esc_url(hl_url('accueil')).'" rel="home"><img src="'.esc_url(plugins_url('hammamluxury/logo-hammamluxury'.($sombre ? '-dark' : '').'.svg', __FILE__)).'" alt="HammamLuxury" width="917" height="200"'.($sombre ? ' loading="lazy"' : '').' /></a>';
});

add_shortcode('hl_langues', function () {
    $cle = is_singular('page') ? get_post_meta(get_queried_object_id(), '_hl_cle', true) : '';
    $out = '<nav class="hl-langues" aria-label="'.esc_attr(hl_t('langues')).'"><ul>';
    foreach (hl_site()['langues'] ?? [] as $code => $l) {
        $cur = $code === hl_lang();
        $out .= '<li><a href="'.esc_url(hl_url($cle ?: 'accueil', $code)).'" lang="'.esc_attr($code).'" hreflang="'.esc_attr($code).'"'.($cur ? ' aria-current="true"' : '').' title="'.esc_attr($l['nom']).'">'.esc_html(strtoupper($code)).'</a></li>';
    }

    return $out.'</ul></nav>';
});

add_shortcode('hl_pied', function () {
    $s = hl_site();
    $t = $s['langues'][hl_lang()] ?? [];
    $lien = fn ($cle, $texte = null) => '<li><a href="'.esc_url(hl_url($cle)).'">'.esc_html($texte ?? $t['titres'][$cle]).'</a></li>';
    $email = esc_html($s['email'] ?? '');

    return '<div class="hl-pied"><div class="hl-pied-grille">'
        .'<div class="hl-pied-marque">'.do_shortcode('[hl_logo fond="sombre"]').'<p>'.esc_html($t['slogan']).'</p></div>'
        .'<nav aria-label="'.esc_attr($t['pied_decouvrir']).'"><h2>'.esc_html($t['pied_decouvrir']).'</h2><ul>'.$lien('soins').$lien('reservation').$lien('apropos').'</ul></nav>'
        .'<nav aria-label="'.esc_attr($t['pied_pro']).'"><h2>'.esc_html($t['pied_pro']).'</h2><ul>'.$lien('partenaires', $t['menu_partenaires']).'</ul></nav>'
        .'<nav aria-label="'.esc_attr($t['pied_infos']).'"><h2>'.esc_html($t['pied_infos']).'</h2><ul>'.$lien('contact').$lien('mentions').$lien('confidentialite').'<li><a href="mailto:'.$email.'">'.$email.'</a></li></ul></nav>'
        .'</div><div class="hl-pied-bas"><p>'.esc_html($t['pied_illustration']).'</p><p>© '.gmdate('Y').' '.esc_html($t['pied_editeur']).'</p>'.do_shortcode('[hl_langues]').'</div></div>';
});

// Formulaire de contact : libellés et message de confirmation dans la langue de la page.
add_filter('wpforms_frontend_form_data', function ($d) {
    $f = hl_t('form');
    if (! $f) {
        return $d;
    }
    foreach ($d['fields'] ?? [] as $i => $champ) {
        $d['fields'][$i]['label'] = $f[$champ['label']] ?? $champ['label'];
    }
    foreach (['submit_text', 'submit_text_processing'] as $k) {
        $d['settings'][$k] = $f[$d['settings'][$k] ?? ''] ?? ($d['settings'][$k] ?? '');
    }

    return $d;
});
add_filter('wpforms_frontend_confirmation_message', fn ($m) => (hl_t('form')['merci'] ?? '') ? '<p>'.esc_html(hl_t('form')['merci']).'</p>' : $m);

// Redirections permanentes des pages retirées.
add_action('template_redirect', function () {
    $chemin = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (in_array($chemin, hl_site()['redirections'] ?? [], true)) {
        wp_safe_redirect(home_url('/'), 301, 'HammamLuxury');
        exit;
    }
}, 1);

// En-têtes de sécurité des pages (les fichiers statiques sont couverts par le fichier .htaccess).
add_action('send_headers', function () {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    if (is_ssl()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
    if (defined('HL_APERCU') && HL_APERCU) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }
});

// Aperçu privé : jamais indexé (constante HL_APERCU dans wp-config.php de l'aperçu uniquement).
if (defined('HL_APERCU') && HL_APERCU) {
    add_filter('wp_robots', fn () => ['noindex' => true, 'nofollow' => true, 'noarchive' => true], 999);
    add_filter('robots_txt', fn () => "User-agent: *\nDisallow: /\n", 999);
}

// Surface d'attaque et poids des pages.
add_filter('xmlrpc_enabled', '__return_false');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
