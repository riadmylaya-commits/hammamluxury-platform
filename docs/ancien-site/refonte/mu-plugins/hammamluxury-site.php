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

add_shortcode('hl_langues', function ($a) {
    $cle = is_singular('page') ? get_post_meta(get_queried_object_id(), '_hl_cle', true) : '';
    if (! empty($a['menu'])) {
        // Téléphone : la langue se change depuis l'en-tête, sans ouvrir le menu ni descendre en bas de page.
        $out = '<details class="hl-langues-menu"><summary aria-label="'.esc_attr(hl_t('langues')).'"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg><span>'.esc_html(strtoupper(hl_lang())).'</span></summary><ul>';
        foreach (hl_site()['langues'] ?? [] as $code => $l) {
            $out .= '<li><a href="'.esc_url(hl_url($cle ?: 'accueil', $code)).'" lang="'.esc_attr($code).'" hreflang="'.esc_attr($code).'" dir="'.esc_attr($l['dir'] ?? 'ltr').'"'.($code === hl_lang() ? ' aria-current="true"' : '').'>'.esc_html($l['nom']).'</a></li>';
        }

        return $out.'</ul></details>';
    }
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

// Messages d'erreur du formulaire dans la langue de la page (validation dans le navigateur et côté serveur).
add_filter('gettext_wpforms-lite', function ($traduit, $texte) {
    static $cles = [
        'Form error message' => 'erreur',
        'This field is required.' => 'requis',
        'Please enter a valid email address.' => 'email',
        'This email address is not allowed.' => 'email',
        'Did you mean %s?' => 'suggestion',
        'Form has not been submitted, please see the errors below.' => 'entete',
        'Your form has not been submitted because data is missing from the entry.' => 'entete',
        'Please wait a little longer before submitting. We’re running a quick security check.' => 'attente',
        'Anti-spam verification failed, please try again later.' => 'spam',
        'Antispam token is invalid.' => 'spam',
        'Antispam filter did not allow your data to pass through.' => 'spam',
        'Anti-spam Honeypot V2 verification was failed, please try again later.' => 'spam',
        'Direct POST requests are not allowed when the AJAX submission is enabled.' => 'spam',
    ];

    return isset($cles[$texte]) && (! is_admin() || wp_doing_ajax()) ? (hl_t('form_err')[$cles[$texte]] ?? $traduit) : $traduit;
}, 10, 2);

// Adresse du visiteur. Derrière Cloudflare, REMOTE_ADDR est celle de Cloudflare : l'en-tête CF-Connecting-IP n'est cru
// que si la connexion vient réellement d'une plage Cloudflare (https://www.cloudflare.com/ips/, relevées le 15/12/2026).
function hl_ip()
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $cf = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
    if ($cf === '' || ! filter_var($cf, FILTER_VALIDATE_IP) || ! ($bin = @inet_pton($ip))) {
        return $ip;
    }
    $plages = ['173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22', '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32'];
    foreach ($plages as $plage) {
        [$net, $bits] = explode('/', $plage);
        $net = inet_pton($net);
        if (strlen($net) !== strlen($bin)) {
            continue;
        }
        $octets = intdiv((int) $bits, 8);
        $reste = (int) $bits % 8;
        if (strncmp($bin, $net, $octets) === 0 && ($reste === 0 || (ord($bin[$octets]) >> (8 - $reste)) === (ord($net[$octets]) >> (8 - $reste)))) {
            return $cf;
        }
    }

    return $ip;
}

// Protection contre les envois abusifs, en plus du jeton et du délai minimal de WPForms :
// cinq envois par heure et par adresse IP (seule une empreinte est conservée), deux liens au plus par message.
add_action('wpforms_process_before', function ($entry, $form_data) {
    $err = hl_t('form_err');
    $cle = 'hl_f_'.md5(wp_salt().hl_ip());
    $n = (int) get_transient($cle);
    $texte = implode(' ', array_map(fn ($v) => is_array($v) ? implode(' ', $v) : (string) $v, $entry['fields'] ?? []));
    $refus = $n >= 5 ? 'limite' : (preg_match_all('#https?://|(?<![/\w.])www\.#i', $texte) > 2 ? 'liens' : '');
    if ($n < 5) {
        set_transient($cle, $n + 1, HOUR_IN_SECONDS);
    }
    if ($refus) {
        wpforms()->obj('process')->errors[$form_data['id']]['header'] = esc_html($err[$refus] ?? '');
    }
}, 10, 2);

// Bandeau : les réservations ne sont pas encore ouvertes (toutes les pages, toutes les langues).
add_action('wp_body_open', function () {
    if (hl_t('annonce')) {
        echo '<p class="hl-annonce"><span>'.esc_html(hl_t('annonce')).'</span> <a href="'.esc_url(hl_url('contact')).'">'.esc_html(hl_t('annonce_lien')).'</a></p>';
    }
});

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
    if ((defined('HL_APERCU') && HL_APERCU) || hl_page_privee()) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }
    // Politique de sécurité du contenu : le site ne charge rien d'un autre domaine. Les scripts et styles en ligne de
    // WordPress et de WPForms imposent 'unsafe-inline' ; l'administration n'est pas concernée.
    if (! is_admin() && ! is_user_logged_in()) {
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-src 'none'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    }
});

// Fiche de démonstration : accessible par son adresse seulement, jamais indexée, absente du plan du site.
function hl_page_privee()
{
    return is_singular('page') && get_post_meta(get_queried_object_id(), '_hl_cle', true) === 'exemple';
}
add_filter('wp_robots', fn ($r) => hl_page_privee() ? ['noindex' => true, 'nofollow' => true, 'noarchive' => true] : $r, 998);
add_filter('aioseo_robots_meta', fn ($r) => hl_page_privee() ? ['noindex' => 'noindex', 'nofollow' => 'nofollow', 'noarchive' => 'noarchive'] : $r);
// La recherche interne ne révèle pas l'adresse de la fiche de démonstration.
add_action('pre_get_posts', function ($q) {
    if (! is_admin() && $q->is_main_query() && $q->is_search()) {
        $q->set('post__not_in', array_merge((array) $q->get('post__not_in'), array_map('intval', array_values(hl_site()['pages']['exemple'] ?? []))));
    }
});

// Fiche de démonstration protégée par mot de passe : un seul champ, consigne dans la langue de la page, titre sans préfixe « Protégé : ».
// Le cookie d'accès de WordPress contient une empreinte du mot de passe : en changer invalide les accès déjà enregistrés.
const HL_ACCES_ESSAIS = 5;
const HL_ACCES_MINUTES = 15;
function hl_acces_cle()
{
    return 'hl_acces_'.md5(hl_ip());
}
add_filter('protected_title_format', fn () => '%s');
add_filter('the_password_form', function ($html, $post = null) {
    $t = [
        'fr' => ['Cette page est réservée aux établissements invités. Saisissez le mot de passe indiqué dans notre message.', 'Mot de passe', 'Voir la fiche', 'Vous ne l’avez pas ? Écrivez-nous :', 'Afficher le mot de passe', 'Masquer le mot de passe', 'Mot de passe incorrect. Vérifiez les majuscules et réessayez.', 'Trop d’essais. Réessayez dans %d minutes ou écrivez-nous.', 'Découvrez, sur un exemple fictif, comment votre établissement serait présenté à vos futurs clients.'],
        'en' => ['This page is reserved for invited establishments. Enter the password given in our message.', 'Password', 'View the listing', 'No password? Write to us:', 'Show password', 'Hide password', 'Incorrect password. Check the capital letters and try again.', 'Too many attempts. Try again in %d minutes or write to us.', 'See, on a fictitious example, how your establishment would be presented to your future guests.'],
        'es' => ['Esta página está reservada a los establecimientos invitados. Introduzca la contraseña indicada en nuestro mensaje.', 'Contraseña', 'Ver la ficha', '¿No la tiene? Escríbanos:', 'Mostrar la contraseña', 'Ocultar la contraseña', 'Contraseña incorrecta. Compruebe las mayúsculas e inténtelo de nuevo.', 'Demasiados intentos. Inténtelo de nuevo en %d minutos o escríbanos.', 'Descubra, con un ejemplo ficticio, cómo se presentaría su establecimiento a sus futuros clientes.'],
        'ar' => ['هذه الصفحة مخصّصة للمؤسسات المدعوّة. أدخلوا كلمة المرور الواردة في رسالتنا.', 'كلمة المرور', 'عرض الصفحة', 'لم تصلكم؟ راسلونا:', 'إظهار كلمة المرور', 'إخفاء كلمة المرور', 'كلمة المرور غير صحيحة. تحققوا من الحروف الكبيرة وأعيدوا المحاولة.', 'محاولات كثيرة. أعيدوا المحاولة بعد %d دقيقة أو راسلونا.', 'اكتشفوا، على مثال وهمي، كيف ستُعرض مؤسستكم على زبنائكم.'],
    ][hl_lang()];
    $email = hl_site()['email'] ?? '';
    $etat = (string) ($_GET['acces'] ?? '');
    $message = $etat === 'attente' ? sprintf($t[7], HL_ACCES_MINUTES) : ($etat === 'erreur' ? $t[6] : '');

    return '<form class="post-password-form hl-acces" action="'.esc_url(site_url('wp-login.php?action=postpass', 'login_post')).'" method="post">'
        .'<p class="hl-acces-intro">'.esc_html($t[8]).'</p>'
        .'<p>'.esc_html($t[0]).'</p>'
        .($message ? '<p class="hl-acces-erreur" role="alert">'.esc_html($message).'</p>' : '')
        .'<p><label for="hl-mdp">'.esc_html($t[1]).'</label><input id="hl-mdp" name="post_password" type="password" required autocomplete="off" autocapitalize="none" spellcheck="false"/>'
        .'<label class="hl-acces-voir"><input type="checkbox" onchange="document.getElementById(\'hl-mdp\').type=this.checked?\'text\':\'password\'"/> '.esc_html($t[4]).'</label>'
        .'<button type="submit">'.esc_html($t[2]).'</button></p>'
        .($email ? '<p class="hl-acces-aide">'.esc_html($t[3]).' <a href="mailto:'.esc_attr($email).'">'.esc_html($email).'</a></p>' : '')
        .'</form>';
}, 10, 2);
// Limitation des essais : cinq erreurs par adresse en quinze minutes, puis attente ; un mot de passe erroné n'ouvre aucun accès.
add_action('login_form_postpass', function () {
    $retour = wp_get_referer() ?: home_url('/');
    // Toutes les fiches de démonstration sont visées, que la requête indique ou non sa page d'origine :
    // sinon un envoi direct, sans passer par le formulaire, échapperait à la limitation.
    $fiches = get_posts(['post_type' => 'page', 'meta_key' => '_hl_cle', 'meta_value' => 'exemple', 'has_password' => true, 'numberposts' => -1, 'suppress_filters' => true]);
    if (! $fiches) {
        return;
    }
    $page = get_post(url_to_postid($retour));
    if (! $page || ! in_array($page->ID, wp_list_pluck($fiches, 'ID'), true)) {
        $page = $fiches[0];
        $retour = get_permalink($page);
    }
    $retour = remove_query_arg('acces', $retour);
    // Verrou par adresse : des essais simultanés sont comptés un par un, pas tous à partir du même compteur.
    global $wpdb;
    if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', hl_acces_cle())) !== 1) {
        // Verrou non obtenu : aucun mot de passe n'est vérifié.
        wp_safe_redirect(add_query_arg('acces', 'attente', $retour));
        exit;
    }
    wp_cache_delete('_transient_'.hl_acces_cle(), 'options');
    wp_cache_delete('_transient_timeout_'.hl_acces_cle(), 'options');
    $essais = (int) get_transient(hl_acces_cle());
    $juste = hash_equals((string) $page->post_password, (string) wp_unslash($_POST['post_password'] ?? ''));
    if ($essais >= HL_ACCES_ESSAIS || ! $juste) {
        if ($essais < HL_ACCES_ESSAIS) {
            set_transient(hl_acces_cle(), ++$essais, HL_ACCES_MINUTES * MINUTE_IN_SECONDS);
        }
        wp_safe_redirect(add_query_arg('acces', $essais >= HL_ACCES_ESSAIS ? 'attente' : 'erreur', $retour));
        exit;
    }
    delete_transient(hl_acces_cle());
});
add_filter('aioseo_sitemap_exclude_posts', fn ($ids) => array_map('intval', array_merge((array) $ids, array_values(hl_site()['pages']['exemple'] ?? []))));

// Données structurées : langue réelle de la page, logo, adresse et contact de l'éditeur.
add_filter('aioseo_schema_output', function ($graph) {
    $loc = ['fr' => 'fr-FR', 'en' => 'en-US', 'es' => 'es-ES', 'ar' => 'ar-MA'][hl_lang()] ?? 'fr-FR';
    foreach ($graph as &$n) {
        if (isset($n['inLanguage'])) {
            $n['inLanguage'] = $loc;
        }
        if (($n['@type'] ?? '') === 'Organization') {
            $n += [
                'legalName' => 'JAUNE ET VERT SARL AU',
                'logo' => ['@type' => 'ImageObject', 'url' => plugins_url('hammamluxury/logo-hammamluxury.svg', __FILE__)],
                'email' => hl_site()['email'] ?? '',
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => '117 Derb Jdid, Bab Doukkala', 'postalCode' => '40032', 'addressLocality' => 'Marrakech', 'addressCountry' => 'MA'],
                'areaServed' => ['@type' => 'Country', 'name' => 'Morocco'],
            ];
        }
    }

    return $graph;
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
