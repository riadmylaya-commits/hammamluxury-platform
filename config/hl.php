<?php

return [
    'currency' => env('HL_CURRENCY', 'MAD'),
    'timezone' => env('HL_TIMEZONE', 'Africa/Casablanca'),
    // Langues proposées : français, anglais, espagnol. L'arabe est suspendu (décision du 17/12/2026) : ses catalogues
    // restent dans lang/ar et ses développements (droite à gauche, PDF) dans le code, mais HL_LOCALES et
    // HL_PANEL_LOCALES ne peuvent plus l'activer. Pour le réactiver un jour : l'ajouter à offered_locales.
    'offered_locales' => $offered = ['fr', 'en', 'es'],
    // Langues actives du site et des espaces. L'espagnol (es) ne s'active que par HL_LOCALES=fr,en,es, après relecture
    // par une personne dont c'est la langue.
    'locales' => array_values(array_intersect($offered, array_map('trim', explode(',', (string) env('HL_LOCALES', 'fr,en'))))) ?: ['fr', 'en'],
    'panel_locales' => array_values(array_intersect($offered, array_map('trim', explode(',', (string) env('HL_PANEL_LOCALES', 'fr,en'))))) ?: ['fr', 'en'],
    // Langues dont les catalogues existent : une adresse dans une langue préparée mais inactive est redirigée (routes/web.php).
    'prepared_locales' => ['fr', 'en', 'es', 'ar'],
    'rtl_locales' => ['ar'],
    'locale_names' => ['fr' => 'Français', 'en' => 'English', 'es' => 'Español', 'ar' => 'العربية'],

    // Durée de vie d'une intention de réservation signée (ne bloque aucune capacité).
    'intent_ttl_minutes' => (int) env('HL_INTENT_TTL_MINUTES', 15),

    // Délai avant expiration automatique d'une demande en attente non traitée par le partenaire.
    'waiting_ttl_hours' => (float) env('HL_WAITING_TTL_HOURS', 2),
    // Heures de service HammamLuxury : le délai de réponse ne court qu'entre ces heures, et seulement lorsque l'établissement est lui aussi ouvert.
    'admin_hours' => [(int) env('HL_ADMIN_HOURS_OPEN', 8), (int) env('HL_ADMIN_HOURS_CLOSE', 21)],
    // Faux : le délai de réponse ignore les horaires de l'établissement (essais automatiques indépendants de l'heure d'exécution).
    'response_follows_spa_hours' => true,
    // Délai (minutes) après l'heure de fin avant passage automatique en « terminée ».
    // Durée de validité du lien de suivi client après la fin de la prestation (jours).
    'manage_link_days' => (int) env('HL_MANAGE_LINK_DAYS', 30),
    // Page « Retrouver ma réservation » : renvoi du lien de suivi à l'adresse de la réservation (false : page fermée, 404).
    // Fermé tant que l'envoi n'est pas réellement distribué (mailer « log » ou « null ») : le client ne reçoit
    // jamais de confirmation pour un lien qui ne partira pas.
    'booking_recovery' => (bool) env('HL_BOOKING_RECOVERY', true)
        && ! in_array(env('MAIL_MAILER', 'log'), ['log', 'null'], true),
    'auto_complete_after_min' => (int) env('HL_AUTO_COMPLETE_AFTER_MIN', 240),

    // Pas de la grille de créneaux et délai minimum avant le début d'une prestation.
    'slot_step_minutes' => (int) env('HL_SLOT_STEP_MINUTES', 30),
    'min_lead_minutes' => (int) env('HL_MIN_LEAD_MINUTES', 60),
    // Fiche référencée : marge ajoutée au délai de réponse pour que la vérification tienne avant le rendez-vous.
    'referenced_lead_margin_minutes' => (int) env('HL_REFERENCED_LEAD_MARGIN_MINUTES', 30),
    // Dernière minute (option du partenaire) : délai de réponse raccourci, compté en heures de service, et marge entre
    // l'expiration et le début du soin. night_requests = false : seules les demandes reçues pendant les heures de service y ont droit.
    'last_minute' => [
        'response_minutes' => (int) env('HL_LAST_MINUTE_RESPONSE_MINUTES', 30),
        'margin_minutes' => (int) env('HL_LAST_MINUTE_MARGIN_MINUTES', 60),
        'night_requests' => (bool) env('HL_LAST_MINUTE_NIGHT_REQUESTS', true),
    ],

    // Nombre maximal de participants par réservation.
    'max_participants' => 20,
    'min_photos' => (int) env('HL_MIN_PHOTOS', 10),
    'max_photos' => (int) env('HL_MAX_PHOTOS', 40),
    // Environnements de recette : aucune page indexée par les moteurs de recherche.
    'noindex' => (bool) env('HL_NOINDEX', false),
    'geocoder_url' => env('HL_GEOCODER_URL', 'https://nominatim.openstreetmap.org/search'),

    // Formulaire Contact public : adresse de réception.
    // Sécurité HTTP : csp_mode = report | enforce | off ; csp_extra = directives supplémentaires
    'csp_mode' => env('HL_CSP_MODE', 'report'),
    'csp_extra' => env('HL_CSP_EXTRA', ''),
    'hsts' => env('HL_HSTS', true),

    // Adresse publique : demandes d'assistance et réponses aux clients, propriétaires et partenaires.
    'contact_email' => env('HL_CONTACT_EMAIL', 'contact@hammamluxury.com'),
    // Administration et alertes techniques (sauvegardes, surveillance, facturation) ; jamais publiée.
    // Secret des retours du service d'envoi (Resend : « whsec_… » ; Brevo : jeton « bearer »). Vide : point d'entrée fermé.
    'mail_webhook_secret' => env('HL_MAIL_WEBHOOK_SECRET', ''),
    'alert_email' => env('HL_ALERT_EMAIL', 'admin@hammamluxury.com'),
    // Reprise automatique des e-mails échoués : uniquement ceux créés depuis moins de N heures ; les plus anciens restent en historique.
    'notification_retry_hours' => (int) env('HL_NOTIFICATION_RETRY_HOURS', 48),
    // Essais autorisés sur les fiches réelles : une réservation créée avec l'une de ces adresses (ou « @domaine ») est marquée « essai » dès sa création.
    'test_booking_emails' => array_values(array_filter(array_map(fn ($a) => mb_strtolower(trim($a)), explode(',', (string) env('HL_TEST_BOOKING_EMAILS', ''))))),
    // Hors production : seuls ces destinataires peuvent recevoir un e-mail réel (séparés par des virgules). Vide : aucun envoi réel.
    'mail_allowlist' => array_values(array_filter(array_map(fn ($a) => mb_strtolower(trim($a)), explode(',', (string) env('HL_MAIL_ALLOWLIST', ''))))),
    // Plafonds du service d'envoi (0 = non suivi ; offre gratuite Brevo : 300 par jour). Alertes à chaque seuil de warn_percents.
    'mail_quota' => [
        'daily' => (int) env('HL_MAIL_DAILY_QUOTA', 0),
        'monthly' => (int) env('HL_MAIL_MONTHLY_QUOTA', 0),
        // Une alerte par seuil et par période (jour, mois).
        'warn_percents' => array_map('intval', explode(',', (string) env('HL_MAIL_QUOTA_WARN_PERCENTS', '80,90,100'))),
        // À partir de ce pourcentage, les e-mails non prioritaires (invitation à l'avis, renvoi du lien de suivi) attendent :
        // la marge restante est gardée pour les e-mails de réservation (demande, confirmation, refus, annulation, expiration).
        'reserve_percent' => (int) env('HL_MAIL_QUOTA_RESERVE_PERCENT', 90),
    ],
    // Durée de conservation des photographies publiées dans les caches (navigateur, Cloudflare).
    'photo_cache_seconds' => (int) env('HL_PHOTO_CACHE_SECONDS', 3600),
    // « Retrouver ma réservation » : limites réglables sans modifier le code, à relever avec la fréquentation.
    'booking_recovery_limits' => [
        'per_ip_hour' => (int) env('HL_RECOVERY_PER_IP_HOUR', 5),
        'per_email_day' => (int) env('HL_RECOVERY_PER_EMAIL_DAY', 2),
        'global_hour' => (int) env('HL_RECOVERY_GLOBAL_HOUR', 30),
        'max_links' => (int) env('HL_RECOVERY_MAX_LINKS', 5),
    ],
    // Date de dernière mise à jour affichée sur CGU / confidentialité / FAQ.
    'legal_updated_at' => env('HL_LEGAL_UPDATED_AT', '2026-12-20'),

    // Fonctionnalités mises en attente (code et données conservés).
    // Commission sur les frais d'annulation tardive ou d'absence : aucune au lancement (les frais sont dus à l'établissement seul).
    // Le réglage ne vaut que pour les réservations créées ensuite : chaque réservation garde la règle en vigueur à sa création.
    'commission_on_fees' => (bool) env('HL_COMMISSION_ON_FEES', false),

    'features' => [
        'promotions' => (bool) env('HL_FEATURE_PROMOTIONS', false),
        // Tarif Non remboursable (réduction ≥ 10 % sur le tarif standard) : désactivé, seul le tarif Standard est proposé.
        'non_refundable' => (bool) env('HL_FEATURE_NON_REFUNDABLE', false),
    ],
    'security' => [
        // Double authentification TOTP exigée pour tout compte administrateur.
        'admin_2fa_required' => (bool) env('HL_ADMIN_2FA_REQUIRED', true),
    ],
    // Commission de lancement : 0 % sur toute nouvelle réservation tant que ce réglage est actif. Le désactiver est une activation commerciale.
    'launch_commission_free' => (bool) env('HL_LAUNCH_COMMISSION_FREE', true),

    'default_commission_pct' => (float) env('HL_DEFAULT_COMMISSION_PCT', 15),

    // Facturation mensuelle des commissions (lot F0). Valeurs par défaut : tout est verrouillé.
    // Les paramètres saisis dans l'Admin (table billing_settings) priment sur ces valeurs ; voir App\Domain\Billing\BillingSettings.
    'billing' => [
        // Aucune émission réelle tant que ce drapeau n'est pas activé explicitement (accord propriétaire + comptable + recette staging).
        'enabled' => false,
        // Premier mois civil facturable (AAAA-MM). Vide = aucun brouillon, aucune émission ; les écritures antérieures sont « legacy ».
        'start_period' => env('HL_BILLING_START_PERIOD'),
        // pending_validation | none | ht_plus_vat | ttc_included — fixé après avis du comptable.
        'vat_mode' => 'pending_validation',
        'vat_rate' => null,
        'due_days' => 15,
        'issue_day' => 5,
        'dispute_until_day' => 4,
        'accountant_validated_at' => null,
        // Plafond légal des règlements en espèces par facture (art. 193 CGI, MAD) : blocage strict, sans dérogation ; valeur à confirmer par le comptable.
        'cash_limit' => 20000,
        // Délai cible (jours) de traitement d'une correction post-émission ; au-delà, rappel à l'administrateur, aucune action automatique.
        'correction_due_days' => 10,
        // Verrous hors interface, jamais lus depuis billing_settings : références écrites de la recette complète et de
        // l'autorisation explicite de la propriétaire, posées uniquement dans le .env du serveur concerné.
        'acceptance_ref' => env('HL_BILLING_ACCEPTANCE_REF'),
        'owner_authorization_ref' => env('HL_BILLING_OWNER_AUTHORIZATION_REF'),
        // Empreinte de l'identité de l'émetteur autorisée par écrit (hl:billing-issuer-fingerprint) ; exigée en production.
        'authorized_issuer_fingerprint' => env('HL_BILLING_ISSUER_FINGERPRINT'),
        // Identité de l'émetteur (HammamLuxury), à compléter dans l'Admin après validation comptable.
        'issuer' => [
            'company_name' => env('HL_BILLING_ISSUER_NAME'),
            'legal_form' => null,
            'ice' => null,
            'tax_id' => null,
            'registry_number' => null,
            'address' => null,
            'bank_account' => null,
        ],
    ],
    // Identité juridique de l'éditeur (Jaune et Vert SARLAU) affichée sur les pages Mentions légales / CGU /
    // Identité de l'éditeur. Informations communes : config/editeur.php (source unique, partagée avec la vitrine) ; le .env
    // du serveur (HL_LEGAL_*) les remplace et porte ce qui est propre à la plateforme ; tant qu'un champ obligatoire manque, la page
    // affiche un repère entre crochets et un bandeau « à compléter » (voir App\Support\LegalIdentity).
    'legal' => [
        'company_name' => env('HL_LEGAL_COMPANY_NAME') ?: (require __DIR__.'/editeur.php')['company_name'],
        'legal_form' => env('HL_LEGAL_FORM') ?: (require __DIR__.'/editeur.php')['legal_form'],
        'capital' => env('HL_LEGAL_CAPITAL') ?: (require __DIR__.'/editeur.php')['capital'],
        'rc_city' => env('HL_LEGAL_RC_CITY') ?: (require __DIR__.'/editeur.php')['rc_city'],
        'rc_number' => env('HL_LEGAL_RC_NUMBER') ?: (require __DIR__.'/editeur.php')['rc_number'],
        'ice' => env('HL_LEGAL_ICE') ?: (require __DIR__.'/editeur.php')['ice'],
        'tax_id' => env('HL_LEGAL_TAX_ID') ?: (require __DIR__.'/editeur.php')['tax_id'],
        'patente' => env('HL_LEGAL_PATENTE') ?: (require __DIR__.'/editeur.php')['patente'],
        'address' => env('HL_LEGAL_ADDRESS') ?: (require __DIR__.'/editeur.php')['address'],
        'publication_director' => env('HL_LEGAL_PUBLICATION_DIRECTOR'),
        'email' => env('HL_LEGAL_EMAIL') ?: env('HL_CONTACT_EMAIL') ?: (require __DIR__.'/editeur.php')['email_public'],
        'phone' => env('HL_LEGAL_PHONE'),
        'cndp' => env('HL_LEGAL_CNDP'),
        'court_city' => env('HL_LEGAL_COURT_CITY') ?: env('HL_LEGAL_RC_CITY') ?: (require __DIR__.'/editeur.php')['rc_city'],
        'retention_years' => (int) env('HL_LEGAL_RETENTION_YEARS', 5),
    ],

    'lock_timeout_seconds' => 5,

    // Proxys de confiance (Cloudflare). Fichier maintenu par deploy/cloudflare-ips.sh ; HL_TRUSTED_PROXIES
    // (liste séparée par des virgules) le complète ou le remplace. Vide = aucun proxy, IP source utilisée telle quelle.
    'trusted_proxies' => array_values(array_filter(array_unique(array_merge(
        is_file($f = storage_path('app/trusted-proxies.txt')) ? preg_split('/\s+/', trim((string) file_get_contents($f))) : [],
        array_map('trim', explode(',', (string) env('HL_TRUSTED_PROXIES', ''))),
    )))),
];
