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

// Sans « sizes=auto », le navigateur choisit la taille d'image d'après la largeur d'écran et non d'après la vignette :
// les photographies recadrées en hauteur (cartes des soins) ne sont plus servies dans une taille trop petite, donc floue.
add_filter('wp_img_tag_add_auto_sizes', '__return_false');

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

// Langue suspendue (arabe) : son adresse directe renvoie vers l'accueil en français, sans afficher de page.
add_action('template_redirect', function () {
    $seg = strtok(trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/'), '/');
    if ($seg !== false && in_array($seg, hl_site()['suspendues'] ?? [], true)) {
        wp_safe_redirect(home_url('/'), 302);
        exit;
    }
}, 1);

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
    $u = [
        'fr' => ['Ce lien d’invitation n’est plus valable. Écrivez-nous pour en recevoir un nouveau.', 'Ouvrez cette page avec le lien personnel reçu dans notre message.'],
        'en' => ['This invitation link is no longer valid. Write to us to receive a new one.', 'Open this page with the personal link given in our message.'],
        'es' => ['Este enlace de invitación ya no es válido. Escríbanos para recibir uno nuevo.', 'Abra esta página con el enlace personal incluido en nuestro mensaje.'],
        'ar' => ['رابط الدعوة هذا لم يعد صالحاً. راسلونا للحصول على رابط جديد.', 'افتحوا هذه الصفحة بالرابط الشخصي الوارد في رسالتنا.'],
    ][hl_lang()];
    $email = hl_site()['email'] ?? '';
    $etat = (string) ($_GET['acces'] ?? '');
    $message = $etat === 'attente' ? sprintf($t[7], HL_ACCES_MINUTES) : ($etat === 'erreur' ? $t[6] : ($etat === 'invitation' ? $u[0] : ''));
    $post = get_post($post);
    $aide = $email ? '<p class="hl-acces-aide">'.esc_html($t[3]).' <a href="mailto:'.esc_attr($email).'">'.esc_html($email).'</a></p>' : '';
    // Aucun mot de passe commun configuré : pas de champ à remplir, seul un lien personnel ouvre la fiche.
    if ($post && get_post_meta($post->ID, '_hl_cle', true) === 'exemple' && $post->post_password === '') {
        return '<div class="post-password-form hl-acces"><p class="hl-acces-intro">'.esc_html($t[8]).'</p>'
            .($message ? '<p class="hl-acces-erreur" role="alert">'.esc_html($message).'</p>' : '')
            .'<p>'.esc_html($u[1]).'</p>'.$aide.'</div>';
    }

    return '<form class="post-password-form hl-acces" action="'.esc_url(site_url('wp-login.php?action=postpass', 'login_post')).'" method="post">'
        .'<p class="hl-acces-intro">'.esc_html($t[8]).'</p>'
        .'<p>'.esc_html($t[0]).'</p>'
        .($message ? '<p class="hl-acces-erreur" role="alert">'.esc_html($message).'</p>' : '')
        .'<p><label for="hl-mdp">'.esc_html($t[1]).'</label><input id="hl-mdp" name="post_password" type="password" required autocomplete="off" autocapitalize="none" spellcheck="false"/>'
        .'<label class="hl-acces-voir"><input type="checkbox" onchange="document.getElementById(\'hl-mdp\').type=this.checked?\'text\':\'password\'"/> '.esc_html($t[4]).'</label>'
        .'<button type="submit">'.esc_html($t[2]).'</button></p>'
        .$aide
        .'</form>';
}, 10, 2);
// Limitation des essais (mot de passe ou lien d'invitation) : cinq erreurs par adresse en quinze minutes, puis attente.
// Retourne '' si l'essai est accepté, sinon 'erreur' ou 'attente'. $juste n'est évalué que sous verrou et hors période d'attente.
function hl_acces_essai(callable $juste)
{
    // Verrou par adresse : des essais simultanés sont comptés un par un, pas tous à partir du même compteur.
    global $wpdb;
    if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', hl_acces_cle())) !== 1) {
        return 'attente'; // verrou non obtenu : rien n'est vérifié
    }
    wp_cache_delete('_transient_'.hl_acces_cle(), 'options');
    wp_cache_delete('_transient_timeout_'.hl_acces_cle(), 'options');
    $essais = (int) get_transient(hl_acces_cle());
    $etat = $essais >= HL_ACCES_ESSAIS ? 'attente' : ($juste() ? '' : 'erreur');
    if ($etat === 'erreur') {
        set_transient(hl_acces_cle(), ++$essais, HL_ACCES_MINUTES * MINUTE_IN_SECONDS);
        $etat = $essais >= HL_ACCES_ESSAIS ? 'attente' : 'erreur';
    } elseif ($etat === '') {
        delete_transient(hl_acces_cle());
    }
    $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', hl_acces_cle()));

    return $etat;
}
add_action('login_form_postpass', function () {
    $retour = wp_get_referer() ?: home_url('/');
    // Toutes les fiches de démonstration sont visées, que la requête indique ou non sa page d'origine :
    // sinon un envoi direct, sans passer par le formulaire, échapperait à la limitation.
    $fiches = get_posts(['post_type' => 'page', 'meta_key' => '_hl_cle', 'meta_value' => 'exemple', 'numberposts' => -1, 'suppress_filters' => true]);
    if (! $fiches) {
        return;
    }
    $page = get_post(url_to_postid($retour));
    if (! $page || ! in_array($page->ID, wp_list_pluck($fiches, 'ID'), true)) {
        $page = $fiches[0];
        $retour = get_permalink($page);
    }
    $retour = remove_query_arg(['acces', 'invitation'], $retour);
    // Aucun mot de passe configuré : aucun essai ne peut être juste (l'accès reste fermé).
    $etat = hl_acces_essai(fn () => $page->post_password !== '' && hash_equals((string) $page->post_password, (string) wp_unslash($_POST['post_password'] ?? '')));
    if ($etat !== '') {
        wp_safe_redirect(add_query_arg('acces', $etat, $retour));
        exit;
    }
});

// Invitations personnelles : un lien par établissement, révocable, avec date d'expiration facultative.
// Seule l'empreinte du jeton est enregistrée ; le lien complet n'est affiché qu'une fois, à sa création.
const HL_INVITATION_COOKIE = 'hl_invitation';
function hl_invitations()
{
    return (array) get_option('hl_invitations', []);
}
function hl_invitation_etat(array $i)
{
    return ! empty($i['revoque']) ? 'revoquee' : (! empty($i['expire']) && $i['expire'] < time() ? 'expiree' : 'active');
}
// Identifiant de l'invitation valide désignée par ce jeton, sinon ''.
function hl_invitation_trouver($jeton)
{
    if (! is_string($jeton) || ! preg_match('/^[A-Za-z0-9]{40}$/', $jeton)) {
        return '';
    }
    $empreinte = hash('sha256', $jeton);
    foreach (hl_invitations() as $id => $i) {
        if (hash_equals((string) $i['empreinte'], $empreinte)) {
            return hl_invitation_etat($i) === 'active' ? (string) $id : '';
        }
    }

    return '';
}
// Le cookie est revérifié à chaque affichage : une révocation ou une expiration prend effet immédiatement.
function hl_invitation_valide()
{
    static $valide = null;

    return $valide ??= hl_invitation_trouver(wp_unslash($_COOKIE[HL_INVITATION_COOKIE] ?? '')) !== '';
}
// Accès fermé par défaut : sans mot de passe configuré ni invitation valide, la fiche n'est jamais affichée
// (page, extrait, recherche, API REST, intégration oEmbed passent tous par ce contrôle).
add_filter('post_password_required', function ($requis, $post) {
    if (! $post || get_post_meta($post->ID, '_hl_cle', true) !== 'exemple') {
        return $requis;
    }
    if (hl_invitation_valide() || current_user_can('edit_post', $post->ID)) {
        return false;
    }

    return $post->post_password === '' ? true : $requis;
}, 10, 2);
// La recherche de l'API REST ne révèle pas non plus la fiche par les mots de son contenu.
add_filter('rest_page_query', function ($args, $requete) {
    if (! empty($requete['search']) && ! current_user_can('edit_pages')) {
        $args['post__not_in'] = array_merge((array) ($args['post__not_in'] ?? []), array_map('intval', array_values(hl_site()['pages']['exemple'] ?? [])));
    }

    return $args;
}, 10, 2);
add_filter('rest_prepare_page', function ($reponse, $post) {
    if (get_post_meta($post->ID, '_hl_cle', true) === 'exemple' && post_password_required($post)) {
        $d = $reponse->get_data();
        foreach (['content', 'excerpt'] as $c) {
            if (isset($d[$c])) {
                $d[$c] = ['rendered' => '', 'protected' => true];
            }
        }
        $reponse->set_data($d);
    }

    return $reponse;
}, 10, 2);
add_action('template_redirect', function () {
    if (! hl_page_privee()) {
        return;
    }
    // Jamais conservée par un cache partagé (Cloudflare, hébergeur) ni par le navigateur.
    nocache_headers();
    header('Cache-Control: private, no-store, max-age=0');
    // « same-origin » : l'adresse de la fiche n'est transmise à aucun autre site, mais le formulaire du mot de passe sait où revenir.
    header('Referrer-Policy: same-origin');
    // Le lien personnel porte son code après le « # » : cette partie n'est jamais transmise au serveur, donc jamais écrite
    // dans ses journaux d'accès. Le script de la page l'envoie ensuite par formulaire (POST), puis l'efface de la barre d'adresse.
    if (! isset($_POST['hl_invitation'])) {
        if (isset($_GET['invitation'])) { // ancien format de lien : refusé sans lecture du code, et retiré de l'adresse
            wp_safe_redirect(add_query_arg('acces', 'invitation', remove_query_arg(['invitation', 'acces'], get_permalink(get_queried_object_id()))));
            exit;
        }

        return;
    }
    $jeton = (string) wp_unslash($_POST['hl_invitation']);
    $page = remove_query_arg(['invitation', 'acces'], get_permalink(get_queried_object_id()));
    $id = '';
    $etat = hl_acces_essai(function () use ($jeton, &$id) {
        return ($id = hl_invitation_trouver($jeton)) !== '';
    });
    if ($etat !== '') {
        wp_safe_redirect(add_query_arg('acces', $etat === 'attente' ? 'attente' : 'invitation', $page));
        exit;
    }
    // Les consultations sont comptées dans une option distincte : une ouverture ne réécrit jamais la liste des invitations,
    // et ne peut donc pas effacer une révocation enregistrée au même instant.
    $toutes = hl_invitations();
    $vues = (array) get_option('hl_invitations_vues', []);
    $vues[$id] = ['vues' => (int) ($vues[$id]['vues'] ?? 0) + 1, 'derniere' => time()];
    update_option('hl_invitations_vues', $vues, false);
    // Le jeton quitte la barre d'adresse : il est gardé dans un cookie inaccessible aux scripts, jusqu'à l'expiration (trente jours au plus).
    $fin = min(time() + 30 * DAY_IN_SECONDS, $toutes[$id]['expire'] ?: PHP_INT_MAX);
    setcookie(HL_INVITATION_COOKIE, $jeton, ['expires' => $fin, 'path' => COOKIEPATH ?: '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax']);
    wp_safe_redirect($page);
    exit;
}, 1);
// Envoi du code d'invitation placé après le « # » du lien personnel.
add_action('wp_head', function () {
    if (! hl_page_privee()) {
        return;
    }
    echo '<script>(function(){var m=/^#invitation=([A-Za-z0-9]{40})$/.exec(location.hash);if(!m)return;'
        .'history.replaceState(null,"",location.pathname);var f=document.createElement("form");f.method="post";f.action=location.pathname;'
        .'var i=document.createElement("input");i.type="hidden";i.name="hl_invitation";i.value=m[1];f.appendChild(i);'
        .'document.documentElement.appendChild(f);f.submit();})();</script>'."\n";
}, 1);

// Photographies et documents privés : rangés hors du dossier servi par le site, donc sans adresse directe.
//   fiche/         → visibles des personnes qui ont accès à la fiche de démonstration (invitation valide ou mot de passe) ;
//   confidentiel/  → administrateurs seulement (autorisations écrites, contrats, pièces d'identité).
// Les photographies destinées à être publiées restent dans la médiathèque habituelle.
function hl_prive_dossier()
{
    return defined('HL_PRIVE_DIR') ? rtrim((string) HL_PRIVE_DIR, '/') : dirname(untrailingslashit(ABSPATH)).'/hl-prive';
}
// Un dossier placé dans le site serait lisible par son adresse : il est refusé.
function hl_prive_dossier_sur()
{
    $d = realpath(hl_prive_dossier());
    $site = realpath(ABSPATH);

    return $d !== false && $site !== false && is_dir($d) && ! str_starts_with($d.'/', rtrim($site, '/').'/');
}
function hl_prive_autorise($classe)
{
    if (current_user_can('manage_options')) {
        return true;
    }
    if ($classe !== 'fiche') {
        return false;
    }
    // Même contrôle que la fiche, refait à chaque fichier : une révocation, une expiration ou un changement de mot de passe ferme aussi les images.
    foreach (get_posts(['post_type' => 'page', 'meta_key' => '_hl_cle', 'meta_value' => 'exemple', 'numberposts' => -1, 'suppress_filters' => true]) as $fiche) {
        if (! post_password_required($fiche)) {
            return true;
        }
    }

    return false;
}
function hl_prive_url($fichier)
{
    return add_query_arg('hl_prive', rawurlencode($fichier), home_url('/'));
}
add_action('init', function () {
    if (! isset($_GET['hl_prive'])) {
        return;
    }
    $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
    $demande = (string) wp_unslash($_GET['hl_prive']);
    nocache_headers();
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    // Même réponse (introuvable) pour un fichier absent, un nom invalide ou un accès refusé : rien n'indique qu'un fichier existe.
    $refus = function () {
        status_header(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Introuvable.');
    };
    if (! preg_match('#^(fiche|confidentiel)/([A-Za-z0-9][A-Za-z0-9_-]*(?:\.[A-Za-z0-9_-]+)*)\.(jpe?g|png|webp|pdf)$#i', $demande, $m)
        || ! hl_prive_dossier_sur() || ! hl_prive_autorise($m[1])) {
        $refus();
    }
    $racine = realpath(hl_prive_dossier());
    $chemin = realpath($racine.'/'.$demande);
    if ($chemin === false || ! is_file($chemin) || ! str_starts_with($chemin, $racine.'/'.$m[1].'/')) {
        $refus();
    }
    $type = $types[strtolower($m[3])];
    header('Content-Type: '.$type);
    header('Content-Length: '.filesize($chemin));
    header('Content-Disposition: '.($type === 'application/pdf' ? 'attachment' : 'inline').'; filename="'.basename($chemin).'"');
    readfile($chemin);
    exit;
}, 1);
// [hl_photo_privee fichier="hammam.jpg" alt="Salle chaude"] : image de la fiche servie sous contrôle d'accès.
add_shortcode('hl_photo_privee', function ($a) {
    $a = shortcode_atts(['fichier' => '', 'alt' => ''], $a);
    if (! preg_match('#^[A-Za-z0-9][A-Za-z0-9._-]*\.(jpe?g|png|webp)$#i', (string) $a['fichier']) || ! hl_prive_autorise('fiche')) {
        return '';
    }

    return '<img class="hl-photo-privee" src="'.esc_url(hl_prive_url('fiche/'.$a['fichier'])).'" alt="'.esc_attr($a['alt']).'" loading="lazy" decoding="async"/>';
});

// Administration : Outils → Invitations (création, expiration, révocation).
add_action('admin_menu', function () {
    add_management_page('Invitations — fiche de démonstration', 'Invitations HammamLuxury', 'manage_options', 'hl-invitations', 'hl_invitations_page');
});
function hl_invitations_page()
{
    if (! current_user_can('manage_options')) {
        return;
    }
    $toutes = hl_invitations();
    $liens = [];
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        check_admin_referer('hl_invitations');
        if (isset($_POST['hl_creer'])) {
            $nom = sanitize_text_field(wp_unslash($_POST['hl_nom'] ?? ''));
            $jour = sanitize_text_field(wp_unslash($_POST['hl_expire'] ?? ''));
            $expire = $jour !== '' ? strtotime($jour.' 23:59:59 '.wp_timezone_string()) : 0;
            if ($nom === '' || $expire === false || ($expire && $expire < time())) {
                echo '<div class="notice notice-error"><p>Indiquez le nom de l’établissement et, si vous en fixez une, une date d’expiration à venir.</p></div>';
            } else {
                $jeton = wp_generate_password(40, false);
                $toutes[wp_generate_password(12, false)] = ['nom' => $nom, 'empreinte' => hash('sha256', $jeton), 'cree' => time(), 'expire' => (int) $expire, 'revoque' => 0, 'vues' => 0, 'derniere' => 0];
                update_option('hl_invitations', $toutes, false);
                foreach ((array) (hl_site()['pages']['exemple'] ?? []) as $langue => $page) {
                    $liens[$langue] = get_permalink($page).'#invitation='.$jeton; // après le « # » : jamais envoyé au serveur ni journalisé
                }
            }
        } elseif (isset($_POST['hl_revoquer'], $toutes[$_POST['hl_revoquer']])) {
            $toutes[sanitize_text_field(wp_unslash($_POST['hl_revoquer']))]['revoque'] = time();
            update_option('hl_invitations', $toutes, false);
        }
    }
    $date = fn ($t) => $t ? wp_date('d/m/Y H:i', $t) : '—';
    $etats = ['active' => 'Active', 'expiree' => 'Expirée', 'revoquee' => 'Révoquée'];
    $fiche = get_post(array_values((array) (hl_site()['pages']['exemple'] ?? []))[0] ?? 0);
    echo '<div class="wrap"><h1>Invitations — fiche de démonstration</h1>';
    echo '<p>Chaque établissement reçoit un lien personnel. Vous pouvez le révoquer à tout moment : il cesse aussitôt de fonctionner, sans gêner les autres invités.</p>';
    echo '<p><strong>Mot de passe commun :</strong> '.($fiche && $fiche->post_password !== '' ? 'configuré' : 'non configuré').'. Sans mot de passe ni invitation valide, la fiche reste fermée.</p>';
    if ($liens) {
        echo '<div class="notice notice-success"><p><strong>Invitation créée.</strong> Copiez le lien maintenant : il ne sera plus affiché.</p><ul>';
        foreach ($liens as $langue => $lien) {
            echo '<li>'.esc_html(strtoupper($langue)).' : <input type="text" readonly class="large-text code" dir="ltr" onfocus="this.select()" value="'.esc_attr($lien).'"/></li>';
        }
        echo '</ul></div>';
    }
    $prive = hl_prive_dossier();
    $compte = fn ($c) => hl_prive_dossier_sur() && is_dir($prive.'/'.$c) ? count(array_filter(scandir($prive.'/'.$c), fn ($f) => is_file($prive.'/'.$c.'/'.$f))) : 0;
    echo '<p><strong>Photographies et documents privés :</strong> '.(hl_prive_dossier_sur()
        ? 'dossier protégé en place, hors du site ('.esc_html($compte('fiche')).' fichier(s) visibles des invités, '.esc_html($compte('confidentiel')).' fichier(s) réservés aux administrateurs).'
        : 'dossier protégé absent ou mal placé : aucun fichier privé n’est servi.').'</p>';
    echo '<h2>Nouvelle invitation</h2><form method="post">'.wp_nonce_field('hl_invitations', '_wpnonce', true, false)
        .'<table class="form-table"><tr><th><label for="hl_nom">Établissement</label></th><td><input id="hl_nom" name="hl_nom" type="text" class="regular-text" required maxlength="120"/></td></tr>'
        .'<tr><th><label for="hl_expire">Date d’expiration</label></th><td><input id="hl_expire" name="hl_expire" type="date" value="'.esc_attr(wp_date('Y-m-d', time() + 30 * DAY_IN_SECONDS)).'"/> <span class="description">Facultative : laissez vide pour un lien sans échéance.</span></td></tr></table>'
        .'<p><button class="button button-primary" name="hl_creer" value="1">Créer le lien personnel</button></p></form>';
    echo '<h2>Invitations</h2><form method="post">'.wp_nonce_field('hl_invitations', '_wpnonce', true, false)
        .'<table class="widefat striped"><thead><tr><th>Établissement</th><th>État</th><th>Créée le</th><th>Expire le</th><th>Ouvertures</th><th>Dernière ouverture</th><th></th></tr></thead><tbody>';
    $vues = (array) get_option('hl_invitations_vues', []);
    foreach (array_reverse($toutes, true) as $id => $i) {
        $etat = hl_invitation_etat($i);
        echo '<tr><td>'.esc_html($i['nom']).'</td><td>'.esc_html($etats[$etat]).'</td><td>'.esc_html($date($i['cree'])).'</td><td>'.esc_html($date($i['expire'])).'</td><td>'.(int) ($vues[$id]['vues'] ?? 0).'</td><td>'.esc_html($date((int) ($vues[$id]['derniere'] ?? 0))).'</td><td>'
            .($etat === 'active' ? '<button class="button" name="hl_revoquer" value="'.esc_attr($id).'" onclick="return confirm(\'Révoquer ce lien ? L’établissement ne pourra plus ouvrir la fiche avec lui.\')">Révoquer</button>' : '').'</td></tr>';
    }
    echo ($toutes ? '' : '<tr><td colspan="7">Aucune invitation.</td></tr>').'</tbody></table></form></div>';
}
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
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => '117, Derb Jdid, Bab Doukkala', 'addressLocality' => 'Marrakech-Médina', 'addressCountry' => 'MA'],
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
