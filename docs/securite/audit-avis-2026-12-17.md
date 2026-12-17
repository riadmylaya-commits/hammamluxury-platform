# Audit des avis de sécurité des composants (17/12/2026)

Source : `composer audit` sur le fichier de versions de la plateforme (base FriendsOfPHP et avis GitHub). Aucune mise à jour n'a été faite sur le site public, la staging ni l'hébergement : tout a été préparé et essayé sur une copie isolée.

**110 avis sur 24 composants** : 13 de gravité haute, 62 moyenne, 21 faible, 14 non notés par l'éditeur (les avis Filament ; je les traite comme moyens).

Après mise à jour sur la copie isolée, `composer audit` ne signale **plus aucun avis**. Toutes les corrections sont des versions correctives de la même branche (aucun changement de version majeure, aucune modification de `composer.json`).

## Synthèse par composant

| Composant | Installée | Après mise à jour | Avis | Utilisation réelle en production | Risque pour HammamLuxury |
|---|---|---|---|---|---|
| `filament/actions` | 3.3.55 | 3.3.62 | 3 | Oui : boutons d'action des espaces partenaire et administrateur | Moyen |
| `filament/filament` | 3.3.55 | 3.3.62 | 3 | Oui : espaces partenaire et administrateur (connexion, inscription partenaire, vérification d'adresse) | Moyen |
| `filament/forms` | 3.3.55 | 3.3.62 | 4 | Oui : tous les formulaires des deux espaces, dont le dépôt de photographies | Moyen |
| `filament/infolists` | 3.3.55 | 3.3.62 | 1 | Oui : fiches de réservation et de facture en lecture | Moyen |
| `filament/notifications` | 3.3.55 | 3.3.62 | 1 | Oui : messages de confirmation des deux espaces | Faible |
| `filament/tables` | 3.3.55 | 3.3.62 | 2 | Oui : listes des deux espaces | Moyen |
| `guzzlehttp/guzzle` | 7.15.5 | 7.19.1 | 6 | Peu : un seul appel sortant (géocodage d'une adresse saisie par l'administration) ; aucun proxy configuré | Faible |
| `guzzlehttp/psr7` | 2.13.1 | 2.13.8 | 1 | Peu : même appel sortant de géocodage | Faible |
| `laravel/framework` | 12.69.2 | 12.77.0 | 29 | Oui : socle de toute la plateforme (formulaires publics, sessions, e-mails, adresses générées) | Moyen à élevé |
| `laravel/pint` (développement) | 1.32.1 | 1.33.0 | 1 | Non : outil de mise en forme du code, sur le poste de développement seulement | Nul en production |
| `league/commonmark` | 2.10.3 | 2.10.14 | 3 | Oui, indirectement : mise en page des e-mails à partir de modèles écrits par nous | Faible |
| `league/csv` | 9.28.0 | 9.31.1 | 1 | Peu : exports de listes de l'administration (Filament) ; aucun fichier CSV reçu du public | Faible |
| `livewire/livewire` | 3.8.9 | 3.8.15 | 1 | Oui : recherche, réservation, suivi et les deux espaces | Moyen |
| `masterminds/html5` | 2.11.0 | 2.13.0 | 2 | Oui, indirectement : lecture du HTML de nos propres modèles pour les PDF (dompdf) ; aucun HTML du public | Faible |
| `nesbot/carbon` | 3.14.0 | 3.15.2 | 2 | Oui : dates affichées ; les formats de date sont fixés dans le code, jamais fournis par un visiteur | Faible |
| `symfony/error-handler` | 7.4.17 | 7.4.27 | 1 | Oui : journal des erreurs du serveur | Faible |
| `symfony/html-sanitizer` | 7.4.19 | 7.4.27 | 9 | Non utilisé par notre code ; présent parce que Filament le demande pour ses champs de texte enrichi, que la plateforme n'emploie pas | Faible |
| `symfony/http-foundation` | 7.4.19 | 7.4.27 | 13 | Oui : lecture de chaque requête (adresse du visiteur derrière Cloudflare, fichiers envoyés, sessions en base MariaDB) | Moyen à élevé |
| `symfony/http-kernel` | 7.4.19 | 7.4.27 | 8 | Oui pour le traitement des requêtes ; le cache HTTP intégré (HttpCache, ESI) n'est pas activé | Faible à moyen |
| `symfony/mailer` | 7.4.19 | 7.4.27 | 4 | Oui : tous les e-mails de la plateforme partent par SMTP | Moyen |
| `symfony/mime` | 7.4.19 | 7.4.27 | 6 | Oui : composition de chaque e-mail, avec le nom et l'adresse saisis par le client | Moyen |
| `symfony/routing` | 7.4.18 | 7.4.27 | 6 | Oui : adresses des pages et liens des e-mails ; routes localisées /fr, /en | Moyen |
| `symfony/yaml` (développement) | 7.4.18 | 7.4.27 | 1 | Non : utilisé par les outils de développement seulement | Nul en production |
| `vlucas/phpdotenv` | 5.7.0 | 5.8.1 | 2 | Oui : lecture du fichier de réglages du serveur, écrit par nous seuls | Très faible |

## Détail des 110 avis

« Corrigée dans » : première version de la branche installée qui n'est plus concernée. Les titres sont ceux des éditeurs, en anglais, pour pouvoir les retrouver.

| N° | Gravité | Composant | Installée | Corrigée dans | Avis (identifiant) | Risque pour HammamLuxury |
|---|---|---|---|---|---|---|
| 1 | Haute | `guzzlehttp/guzzle` | 7.15.5 | 7.19.1 | [Proxy request header used as the HTTP proxy on CLI application servers in guzzlehttp/guzzle](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw) (PKSA-m2sm-vwsc-j9wy) | Faible : aucun proxy sortant n'est configuré |
| 2 | Haute | `laravel/framework` | 12.69.2 | 12.74.0 | [Numeric validation can exhaust resources via extreme exponent input](https://github.com/laravel/framework/security/advisories/GHSA-c25c-x5r7-2v5m) (CVE-2026-142610) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 3 | Haute | `laravel/framework` | 12.69.2 | 12.74.0 | [Denial of service via crafted JSON request body](https://github.com/laravel/framework/security/advisories/GHSA-8h64-cpq2-9h2g) (CVE-2026-142612) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 4 | Haute | `symfony/html-sanitizer` | 7.4.19 | 7.4.27 | [CVE-2026-151736: Unclosed Formatting Elements Make HtmlSanitizer Exhaust the Memory on PHP 8.4 and Higher](https://symfony.com/cve-2026-151736) (CVE-2026-151736) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 5 | Haute | `symfony/http-foundation` | 7.4.19 | 7.4.27 | [CVE-2026-149628: Parameter Names That PHP Reads Differently Let Clients Change URIs Signed by UriSigner](https://symfony.com/cve-2026-149628) (CVE-2026-149628) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 6 | Haute | `symfony/http-foundation` | 7.4.19 | 7.4.27 | [CVE-2026-151726: PdoSessionHandler Drops the TLS Options of PostgreSQL URLs, Sending the Password in Clear to an Attacker on the Network Path](https://symfony.com/cve-2026-151726) (CVE-2026-151726) | Non concerné : base MariaDB, pas PostgreSQL |
| 7 | Haute | `symfony/http-foundation` | 7.4.19 | 7.4.27 | [CVE-2026-149603: Crafted Multipart Requests Make FileBag Create Uploaded Files That Point to Any Server File](https://symfony.com/cve-2026-149603) (CVE-2026-149603) | À corriger : le dépôt de photographies par les partenaires est concerné |
| 8 | Haute | `symfony/http-kernel` | 7.4.19 | 7.4.27 | [CVE-2026-149617: HttpCache Processes ESI Tags Found in CDATA Sections, Letting Clients Exhaust the Server or Inject Markup](https://symfony.com/cve-2026-149617) (CVE-2026-149617) | Non concerné : le cache HTTP intégré n'est pas activé |
| 9 | Haute | `symfony/http-kernel` | 7.4.19 | 7.4.24 | [CVE-2026-133743: Inline Fragments Let Untrusted Forwarded Headers Change the URLs of asset() and absolute_url(): Incomplete Fix for CVE-2026-123339](https://symfony.com/cve-2026-133743) (CVE-2026-133743) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 10 | Haute | `symfony/mime` | 7.4.19 | 7.4.27 | [CVE-2026-149606: Long Runs of White Space in Email Headers Make Mime Take Quadratic Time](https://symfony.com/cve-2026-149606) (CVE-2026-149606) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 11 | Haute | `symfony/mime` | 7.4.19 | 7.4.27 | [CVE-2026-149604: Invalid UTF-8 in an Email Header Makes Mime Exhaust the Memory of the Process](https://symfony.com/cve-2026-149604) (CVE-2026-149604) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 12 | Haute | `symfony/mime` | 7.4.19 | 7.4.27 | [CVE-2026-149605: Crafted Display Names Make Mime Backtrack for Seconds When Rendering an Email](https://symfony.com/cve-2026-149605) (CVE-2026-149605) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 13 | Haute | `symfony/yaml` | 7.4.18 | 7.4.23 | [Exponential and Quadratic Parse Times in the YAML Parser Let a Single Document Hold a Process](https://github.com/symfony/symfony/security/advisories/GHSA-hwfg-qwvh-2wfx) (CVE-2026-123792) | Aucun en production : outil de développement |
| 14 | Moyenne | `guzzlehttp/guzzle` | 7.15.5 | 7.16.5 | [Malformed proxy URL can silently bypass the configured proxy in guzzlehttp/guzzle](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8h8-pjjq-cq2h) (PKSA-3rbx-zm6m-g9fw) | Faible : aucun proxy sortant n'est configuré |
| 15 | Moyenne | `guzzlehttp/guzzle` | 7.15.5 | 7.16.3 | [Malformed bracketed host can bypass host-based checks in guzzlehttp/guzzle](https://github.com/guzzle/guzzle/security/advisories/GHSA-hpvq-6rrx-pc47) (PKSA-ts7w-qjfc-3p2g) | Faible |
| 16 | Moyenne | `guzzlehttp/psr7` | 2.13.1 | 2.13.4 | [Host Confusion via Incomplete Bracketed Host Validation in guzzlehttp/psr7](https://github.com/guzzle/psr7/security/advisories/GHSA-jwvc-hj95-82hh) (PKSA-hrz5-55gq-w5ft) | À corriger par prudence : contournement possible d'un contrôle de saisie ; nos formulaires publics valident peu de tableaux |
| 17 | Moyenne | `laravel/framework` | 12.69.2 | 12.77.0 | [Operator injection in the two-argument form of whereRelation(), wherePivot() and whereNot()](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr) (PKSA-t3j2-z489-s8s7) | Peu probable : fonction non employée par notre code |
| 18 | Moyenne | `laravel/framework` | 12.69.2 | 12.76.0 | [TrustProxies accepts non-path X-Forwarded-Prefix values, allowing generated URLs and password reset links to point to another host](https://github.com/laravel/framework/security/advisories/GHSA-mgcq-m6gm-6rf9) (PKSA-3hwq-8887-7jyg) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 19 | Moyenne | `laravel/framework` | 12.69.2 | 12.76.0 | [Memory exhaustion in validation message formatting via placeholders in wildcard array keys](https://github.com/laravel/framework/security/advisories/GHSA-95r9-r7qm-3h5q) (PKSA-5dj2-fd25-jhbd) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 20 | Moyenne | `laravel/framework` | 12.69.2 | 12.76.0 | [Unvalidated X-Forwarded-Prefix from trusted proxies allows URL injection into generated URLs and password-reset mail](https://github.com/laravel/framework/security/advisories/GHSA-584h-q53v-xhgf) (PKSA-wc5q-4dzj-9kcd) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 21 | Moyenne | `laravel/framework` | 12.69.2 | 12.76.0 | [Unescaped Vite asset tag attributes with trusted X-Forwarded-Prefix allow HTML injection in framework](https://github.com/laravel/framework/security/advisories/GHSA-ghf7-h74p-xxrm) (PKSA-xdzw-wz88-g4fr) | Peu probable : fonction non employée par notre code |
| 22 | Moyenne | `laravel/framework` | 12.69.2 | 12.76.0 | [Open redirect bypass in RedirectResponse::enforceSameOrigin() via backslash URL parser mismatch](https://github.com/laravel/framework/security/advisories/GHSA-fm9p-5jp3-v552) (PKSA-h3t8-9js4-fnmt) | Faible : redirection vers un autre site, utile à un hameçonnage |
| 23 | Moyenne | `laravel/framework` | 12.69.2 | 12.75.0 | [Distinct validation rule bypass with invalid UTF-8 array keys](https://github.com/laravel/framework/security/advisories/GHSA-c7rh-m4h3-jw44) (PKSA-8xww-thk8-8pd2) | À corriger par prudence : contournement possible d'un contrôle de saisie ; nos formulaires publics valident peu de tableaux |
| 24 | Moyenne | `laravel/framework` | 12.69.2 | 12.75.0 | [Denial of Service using the `distinct` validation rule](https://github.com/laravel/framework/security/advisories/GHSA-jrc9-gpx2-4p3r) (PKSA-72qz-99bg-gc1h) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 25 | Moyenne | `laravel/framework` | 12.69.2 | 12.75.0 | [Input validation bypass using `distinct` empty keys](https://github.com/laravel/framework/security/advisories/GHSA-w89r-9vfr-qfrm) (PKSA-9k58-88tz-n56v) | À corriger par prudence : contournement possible d'un contrôle de saisie ; nos formulaires publics valident peu de tableaux |
| 26 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [Sanctum guard can resolve the lowest-ID user when evaluated inside an eager-loaded Eloquent relation definition](https://github.com/laravel/framework/security/advisories/GHSA-vfxr-r8f8-gfmp) (CVE-2026-142636) | Non concerné : Sanctum n'est pas installé |
| 27 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [Fluent Rule::exists() and Rule::unique() where() values can be interpreted as reserved predicates instead of literal values](https://github.com/laravel/framework/security/advisories/GHSA-ch34-gjmh-c4hp) (CVE-2026-142637) | À corriger par prudence : contournement possible d'un contrôle de saisie ; nos formulaires publics valident peu de tableaux |
| 28 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [Quadratic regex backtracking in the decimal validation rule can cause denial of service](https://github.com/laravel/framework/security/advisories/GHSA-h84h-g58v-xg2h) (CVE-2026-142644) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 29 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [File validation bypass via empty input field colliding with an upload in Request::all()](https://github.com/laravel/framework/security/advisories/GHSA-hxc4-wvjf-r59p) (CVE-2026-142641) | À corriger : le dépôt de photographies par les partenaires est concerné |
| 30 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [XSS via unescaped Stringable values in Blade component attribute bag](https://github.com/laravel/framework/security/advisories/GHSA-hv67-wfqj-w9xv) (CVE-2026-142642) | À corriger par prudence : affichage de textes saisis par un partenaire ou un client |
| 31 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [Unbounded $ref chain resolution in Illuminate\JsonSchema\Deserializer allows denial of service](https://github.com/laravel/framework/security/advisories/GHSA-cgwv-q695-mj8g) (CVE-2026-142623) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 32 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [Validation exists rule can be bypassed with integer or boolean input on MySQL/MariaDB](https://github.com/laravel/framework/security/advisories/GHSA-wwq3-m3j5-wv66) (CVE-2026-142643) | À corriger par prudence : contournement possible d'un contrôle de saisie ; nos formulaires publics valident peu de tableaux |
| 33 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [Unescaped bound attributes on Blade dynamic components that resolve to class-based components](https://github.com/laravel/framework/security/advisories/GHSA-9966-43cq-4mpr) (CVE-2026-142638) | Peu probable : fonction non employée par notre code |
| 34 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [IP Spoofing via Host Header in TrustProxies Middleware Forge/Vapor Auto-Detection](https://github.com/laravel/framework/security/advisories/GHSA-559m-v249-7qw2) (CVE-2026-142635) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 35 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [Eloquent mass-assignment guard bypass via attribute-name normalization mismatch](https://github.com/laravel/framework/security/advisories/GHSA-6pxv-c29g-cc5h) (CVE-2026-142634) | À corriger par prudence : contournement possible d'un contrôle de saisie ; nos formulaires publics valident peu de tableaux |
| 36 | Moyenne | `laravel/framework` | 12.69.2 | 12.73.0 | [Empty array key validation bypass](https://github.com/laravel/framework/security/advisories/GHSA-cq3g-fj94-c8p3) (CVE-2026-142611) | À corriger par prudence : contournement possible d'un contrôle de saisie ; nos formulaires publics valident peu de tableaux |
| 37 | Moyenne | `laravel/framework` | 12.69.2 | 12.72.0 | [Temporary signed URL expiration bypass](https://github.com/laravel/framework/security/advisories/GHSA-v5ch-g375-82r6) (CVE-2026-142645) | Faible à moyen : liens signés employés par la vérification d'adresse des partenaires |
| 38 | Moyenne | `laravel/framework` | 12.69.2 | 12.72.0 | [Temporary signed URL expiration bypass via unencoded numeric-keyed route parameters](https://github.com/laravel/framework/security/advisories/GHSA-6rv8-qj5v-p8ch) (CVE-2026-142647) | Faible à moyen : liens signés employés par la vérification d'adresse des partenaires |
| 39 | Moyenne | `laravel/framework` | 12.69.2 | 12.72.0 | [Nested sometimes validation rules skipped when value is __missing__](https://github.com/laravel/framework/security/advisories/GHSA-f3ph-5p6j-34xr) (CVE-2026-142624) | À corriger par prudence : contournement possible d'un contrôle de saisie ; nos formulaires publics valident peu de tableaux |
| 40 | Moyenne | `laravel/framework` | 12.69.2 | 12.72.0 | [Denial of service in email validation via oversized Unicode domains](https://github.com/laravel/framework/security/advisories/GHSA-cvfq-f547-rv2g) (CVE-2026-142625) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 41 | Moyenne | `laravel/pint` | 1.32.1 | 1.32.2 | [Arbitrary file write outside the project](https://github.com/laravel/pint/security/advisories/GHSA-x3fj-vxgr-g763) (PKSA-dsy9-9bhh-pkx6) | Faible |
| 42 | Moyenne | `league/commonmark` | 2.10.3 | version suivant 2.10.8 | [Inefficient regular expressions allow denial of service, especially with PCRE JIT disabled](https://github.com/thephpleague/commonmark/security/advisories/GHSA-jj45-w5cj-2hc8) (PKSA-2bmm-q557-5vc9) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 43 | Moyenne | `league/commonmark` | 2.10.3 | 2.10.8 | [Excessive backtracking in AttributesExtension attribute list parsing](https://github.com/thephpleague/commonmark/security/advisories/GHSA-8q9g-2c37-97xp) (PKSA-r8hh-2rbv-9n38) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 44 | Moyenne | `league/csv` | 9.28.0 | 9.28.1 | [CharsetConverter - Denial of Service through unbounded buffering of invalid multibyte sequences](https://github.com/thephpleague/csv/security/advisories/GHSA-m9j4-54gj-jvf8) (PKSA-kwst-yd6p-pksp) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 45 | Moyenne | `livewire/livewire` | 3.8.9 | 3.8.12 | [Changing the Host can bypass Livewire persistent middleware](https://github.com/livewire/livewire/security/advisories/GHSA-vw9g-2c4c-g767) (PKSA-bgcc-gf18-7tnb) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 46 | Moyenne | `masterminds/html5` | 2.11.0 | version suivant 2.11.0 | [Quadratic parse-error bookkeeping, unescaped xmlns:* serialization, xmlns TypeError and invalid UTF-8 deletion in masterminds/html5](https://github.com/Masterminds/html5-php/security/advisories/GHSA-pj59-fvjc-74pp) (PKSA-cnsr-z4mf-dxg5) | À corriger par prudence : affichage de textes saisis par un partenaire ou un client |
| 47 | Moyenne | `masterminds/html5` | 2.11.0 | version suivant 2.11.0 | [Parser converts safe attributes containing form feed characters into dangerous attributes](https://github.com/Masterminds/html5-php/security/advisories/GHSA-6c7p-58mg-f5jv) (PKSA-hwqc-tm2g-7g35) | Faible |
| 48 | Moyenne | `nesbot/carbon` | 3.14.0 | version suivant 3.15.1 | [isoFormat() and translatedFormat() take quadratic time in the length of the format string](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-2v85-79j8-g549) (CVE-2026-141398) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 49 | Moyenne | `nesbot/carbon` | 3.14.0 | version suivant 3.15.1 | [CarbonInterval::fromString() takes quadratic time in the number of parts (CPU exhaustion from a long duration string)](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5m4p-gmwq-gpww) (CVE-2026-140253) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 50 | Moyenne | `symfony/error-handler` | 7.4.17 | 7.4.27 | [CVE-2026-149630: "{exception}" in Exception Messages Makes ErrorListener and ErrorHandler Log the Whole Exception Once per Occurrence](https://symfony.com/cve-2026-149630) (CVE-2026-149630) | Faible |
| 51 | Moyenne | `symfony/html-sanitizer` | 7.4.19 | 7.4.24 | [CVE-2026-133756: HtmlSanitizer Doesn't Check Meta Refresh URLs Whose Time Follows a Vertical Tab or a Unicode Space: Incomplete Fix for CVE-2026-121373](https://symfony.com/cve-2026-133756) (CVE-2026-133756) | Non exposé : le nettoyeur HTML n'est pas appelé par la plateforme |
| 52 | Moyenne | `symfony/html-sanitizer` | 7.4.19 | 7.4.23 | [HtmlSanitizer MetaRefreshAttributeSanitizer Matches Only a Narrow Subset of the Browser Refresh Grammar: Incomplete Fix for CVE-2026-48761](https://github.com/symfony/symfony/security/advisories/GHSA-wm2w-4mgj-vw33) (CVE-2026-121373) | Non exposé : le nettoyeur HTML n'est pas appelé par la plateforme |
| 53 | Moyenne | `symfony/http-foundation` | 7.4.19 | 7.4.27 | [CVE-2026-151222: Query Strings That PHP and Request::getUri() Read Differently Let Clients Poison the HttpCache Entry of Another URL](https://symfony.com/cve-2026-151222) (CVE-2026-151222) | Non concerné : le cache HTTP intégré n'est pas activé |
| 54 | Moyenne | `symfony/http-foundation` | 7.4.19 | 7.4.27 | [CVE-2026-149601: Session Handlers That Don't Lock Let a Concurrent Request Recreate a Session Destroyed by a Logout](https://symfony.com/cve-2026-149601) (CVE-2026-149601) | Faible |
| 55 | Moyenne | `symfony/http-foundation` | 7.4.19 | 7.4.27 | [CVE-2026-149622: Trusted Forwarded Headers Sent on Several Lines Let Clients Choose Their IP](https://symfony.com/cve-2026-149622) (CVE-2026-149622) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 56 | Moyenne | `symfony/http-foundation` | 7.4.19 | 7.4.27 | [CVE-2026-149602: Malformed or Long Values in a Trusted Forwarded Header Let Clients Choose Their IP](https://symfony.com/cve-2026-149602) (CVE-2026-149602) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 57 | Moyenne | `symfony/http-foundation` | 7.4.19 | 7.4.23 | [The "private_ranges" Trusted Proxies Shortcut Trusts Clients Presenting an IPv4-Mapped, 6to4, Teredo or NAT64 Address as Reverse Proxies](https://github.com/symfony/symfony/security/advisories/GHSA-xg2q-4rrq-657q) (CVE-2026-121619) | Faible |
| 58 | Moyenne | `symfony/http-foundation` | 7.4.19 | 7.4.23 | [CVE-2026-133748: NoPrivateNetworkHttpClient With Custom Subnets Lets IPv4-Mapped Addresses Through](https://symfony.com/cve-2026-133748) (CVE-2026-133748) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 59 | Moyenne | `symfony/http-foundation` | 7.4.19 | 7.4.23 | [CVE-2026-135802: Generated URLs Can Point to a Host Chosen by the Client](https://symfony.com/cve-2026-135802) (CVE-2026-135802) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 60 | Moyenne | `symfony/http-foundation` | 7.4.19 | 7.4.23 | [CVE-2026-118514: HEAD Requests Bypass the methods Option of security.access_control Rules and Firewalls: Incomplete Fix for CVE-2026-45075](https://symfony.com/cve-2026-118514) (CVE-2026-118514) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 61 | Moyenne | `symfony/http-kernel` | 7.4.19 | 7.4.27 | [CVE-2026-149636: Malformed Payloads Exhaust the Memory While the Serializer Collects Denormalization Errors](https://symfony.com/cve-2026-149636) (CVE-2026-149636) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 62 | Moyenne | `symfony/http-kernel` | 7.4.19 | 7.4.27 | [CVE-2026-149646: Colliding xxh128 Digests Let One Response Body Replace the Body of Another URL in the HttpCache Store](https://symfony.com/cve-2026-149646) (CVE-2026-149646) | Non concerné : le cache HTTP intégré n'est pas activé |
| 63 | Moyenne | `symfony/http-kernel` | 7.4.19 | 7.4.27 | [CVE-2026-149623: Conditional Requests of a Client Make HttpCache Serve an Outdated Response to Everyone](https://symfony.com/cve-2026-149623) (CVE-2026-149623) | Non concerné : le cache HTTP intégré n'est pas activé |
| 64 | Moyenne | `symfony/http-kernel` | 7.4.19 | 7.4.27 | [CVE-2026-149618: HttpCache's default_ttl Option Makes Responses Marked Private Public and Serves Them to Other Clients](https://symfony.com/cve-2026-149618) (CVE-2026-149618) | Non concerné : le cache HTTP intégré n'est pas activé |
| 65 | Moyenne | `symfony/http-kernel` | 7.4.19 | 7.4.27 | [CVE-2026-149630: "{exception}" in Exception Messages Makes ErrorListener and ErrorHandler Log the Whole Exception Once per Occurrence](https://symfony.com/cve-2026-149630) (CVE-2026-149630) | Faible |
| 66 | Moyenne | `symfony/mailer` | 7.4.19 | 7.4.27 | [CVE-2026-149610: Bare Line Feeds in Messages Let SmtpTransport Send Content as SMTP Commands](https://symfony.com/cve-2026-149610) (CVE-2026-149610) | À corriger : les e-mails reprennent le nom et l'adresse saisis par le client |
| 67 | Moyenne | `symfony/mailer` | 7.4.19 | 7.4.24 | [CVE-2026-133751: Mailer's require_tls Can Be Bypassed by a Man in the Middle](https://symfony.com/cve-2026-133751) (CVE-2026-133751) | À corriger : les e-mails reprennent le nom et l'adresse saisis par le client |
| 68 | Moyenne | `symfony/mailer` | 7.4.19 | 7.4.24 | [CVE-2026-133755: Mailer Trusts Replies That a Man in the Middle Injects Right After STARTTLS](https://symfony.com/cve-2026-133755) (CVE-2026-133755) | À corriger : les e-mails reprennent le nom et l'adresse saisis par le client |
| 69 | Moyenne | `symfony/mime` | 7.4.19 | 7.4.27 | [CVE-2026-149607: Mime Sends Emails to Another Domain When a Valid Address Has Angle Brackets in Its Local Part](https://symfony.com/cve-2026-149607) (CVE-2026-149607) | À corriger : les e-mails reprennent le nom et l'adresse saisis par le client |
| 70 | Moyenne | `symfony/mime` | 7.4.19 | 7.4.22 | [CVE-2026-45070: Email Header Injection via Non-Token Characters in Mime Parameter Names](https://symfony.com/cve-2026-45070) (CVE-2026-45070) | À corriger : les e-mails reprennent le nom et l'adresse saisis par le client |
| 71 | Moyenne | `symfony/routing` | 7.4.18 | 7.4.27 | [CVE-2026-149620: Localized Routes Spelled With {!_locale} Match Any Locale, Bypassing access_control Rules](https://symfony.com/cve-2026-149620) (CVE-2026-149620) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 72 | Moyenne | `symfony/routing` | 7.4.18 | 7.4.27 | [CVE-2026-149619: Routes Made Only of Optional Variables Match URLs With an Empty First Segment, Bypassing access_control Rules](https://symfony.com/cve-2026-149619) (CVE-2026-149619) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 73 | Moyenne | `symfony/routing` | 7.4.18 | 7.4.24 | [CVE-2026-133746: UrlGenerator Can Still Generate URLs to Another Host: Incomplete Fix for CVE-2026-45065](https://symfony.com/cve-2026-133746) (CVE-2026-133746) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 74 | Moyenne | `symfony/routing` | 7.4.18 | 7.4.24 | [CVE-2026-133754: UrlGenerator Lets Host Placeholder Values Send Generated URLs to Another Host](https://symfony.com/cve-2026-133754) (CVE-2026-133754) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 75 | Moyenne | `symfony/routing` | 7.4.18 | 7.4.23 | [CVE-2026-118516: Host Placeholders Can Match the Start of the Path in Compiled URL Matchers, Bypassing Path-Based Access Control](https://symfony.com/cve-2026-118516) (CVE-2026-118516) | À corriger : la plateforme est derrière Cloudflare et envoie des liens par e-mail ; un lien pointant vers un autre site serait une tromperie possible |
| 76 | Faible | `guzzlehttp/guzzle` | 7.15.5 | 7.17.4 | [Response header lines misread as separate headers in guzzlehttp/guzzle](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8xj-qg45-4pvq) (PKSA-3vmw-783p-b41f) | Faible |
| 77 | Faible | `guzzlehttp/guzzle` | 7.15.5 | 7.17.1 | [Proxy credentials disclosed to tunneled origins by the stream handler in guzzlehttp/guzzle](https://github.com/guzzle/guzzle/security/advisories/GHSA-fhrc-5gm6-wm85) (PKSA-qbjw-g7cw-56zd) | Faible : aucun proxy sortant n'est configuré |
| 78 | Faible | `guzzlehttp/guzzle` | 7.15.5 | 7.16.3 | [URI fragments disclosed in stream handler request targets in guzzlehttp/guzzle](https://github.com/guzzle/guzzle/security/advisories/GHSA-gqx6-m769-3x35) (PKSA-w3q2-571g-f8mk) | Faible |
| 79 | Faible | `laravel/framework` | 12.69.2 | 12.74.0 | [HTML attribute injection in Markdown mail when Markdown::withSecuredEncoding() is enabled](https://github.com/laravel/framework/security/advisories/GHSA-58jq-583v-r2jw) (PKSA-831d-m9yh-dqkh) | À corriger par prudence : affichage de textes saisis par un partenaire ou un client |
| 80 | Faible | `laravel/framework` | 12.69.2 | 12.73.0 | [Markdown secured encoding bypassed when Blade views are cached](https://github.com/laravel/framework/security/advisories/GHSA-5xc4-gpwg-p8wq) (CVE-2026-142626) | Faible |
| 81 | Faible | `laravel/framework` | 12.69.2 | 12.71.0 | [Task Output Injection - Concurrency Process](https://github.com/laravel/framework/security/advisories/GHSA-63hm-g96r-2m2q) (CVE-2026-128083) | Peu probable : fonction non employée par notre code |
| 82 | Faible | `league/commonmark` | 2.10.3 | 2.10.8 | [`max_delimiters_per_line` undercounted long delimiter runs](https://github.com/thephpleague/commonmark/security/advisories/GHSA-h4px-59g8-q37c) (PKSA-m1cp-gj4q-vmzp) | Faible |
| 83 | Faible | `symfony/html-sanitizer` | 7.4.19 | 7.4.27 | [CVE-2026-151731: HtmlSanitizer Ignores dropElement() and blockElement() for Elements of Another Context When the Default Action Is Allow](https://symfony.com/cve-2026-151731) (CVE-2026-151731) | Non exposé : le nettoyeur HTML n'est pas appelé par la plateforme |
| 84 | Faible | `symfony/html-sanitizer` | 7.4.19 | 7.4.27 | [CVE-2026-151732: HtmlSanitizer Applies No URL Policy to xlink:href on PHP 8.4 and Higher: Incomplete Fix for CVE-2026-48761](https://symfony.com/cve-2026-151732) (CVE-2026-151732) | Non exposé : le nettoyeur HTML n'est pas appelé par la plateforme |
| 85 | Faible | `symfony/html-sanitizer` | 7.4.19 | 7.4.27 | [CVE-2026-151727: HtmlSanitizer Keeps the SVG Animations That Set a javascript: Link](https://symfony.com/cve-2026-151727) (CVE-2026-151727) | Non exposé : le nettoyeur HTML n'est pas appelé par la plateforme |
| 86 | Faible | `symfony/html-sanitizer` | 7.4.19 | 7.4.26 | [CVE-2026-146979: Deeply Nested HTML Makes HtmlSanitizer Crash the PHP Process](https://symfony.com/cve-2026-146979) (CVE-2026-146979) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 87 | Faible | `symfony/html-sanitizer` | 7.4.19 | 7.4.23 | [HtmlSanitizer Does Not URL-Sanitize srcset and imagesrcset: Media Scheme and Host Allow-List Bypass](https://github.com/symfony/symfony/security/advisories/GHSA-q8jq-xrf4-v5j8) (CVE-2026-121949) | Non exposé : le nettoyeur HTML n'est pas appelé par la plateforme |
| 88 | Faible | `symfony/html-sanitizer` | 7.4.19 | 7.4.23 | [CVE-2026-118517: HtmlSanitizer allowLinkHosts() / allowMediaHosts() Bypass via URLs Without a Well-Formed Authority: Incomplete Fix for CVE-2026-45066](https://symfony.com/cve-2026-118517) (CVE-2026-118517) | Non exposé : le nettoyeur HTML n'est pas appelé par la plateforme |
| 89 | Faible | `symfony/http-foundation` | 7.4.19 | 7.4.27 | [CVE-2026-150267: Sessions Encrypted with SodiumMarshaller Are Stored in Plaintext When PHP Only Updates Their Timestamp](https://symfony.com/cve-2026-150267) (CVE-2026-150267) | Non concerné : ce chiffrement de session n'est pas utilisé |
| 90 | Faible | `symfony/http-foundation` | 7.4.19 | 7.4.23 | [CVE-2026-135801: Path Rules Enforced in Front of PHP Can Be Bypassed by Appending the Path to the Script Name](https://symfony.com/cve-2026-135801) (CVE-2026-135801) | Faible |
| 91 | Faible | `symfony/http-kernel` | 7.4.19 | 7.4.23 | [Inline Fragments Let Untrusted Forwarded Headers Set the Host, Scheme and Port of the URLs Generated for the Main Request](https://github.com/symfony/symfony/security/advisories/GHSA-wg5q-m2ww-f3c9) (CVE-2026-123339) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 92 | Faible | `symfony/mailer` | 7.4.19 | 7.4.27 | [CVE-2026-151733: S/MIME Encrypted Messages Reveal Their Blind Copies to the Other Recipients](https://symfony.com/cve-2026-151733) (CVE-2026-151733) | Non concerné : la plateforme ne signe ni ne chiffre elle-même ses e-mails |
| 93 | Faible | `symfony/mime` | 7.4.19 | 7.4.27 | [CVE-2026-149608: DkimSigner Doesn't Sign the Headers of the Body Part, Letting Recipients Change What a Signed Email Shows](https://symfony.com/cve-2026-149608) (CVE-2026-149608) | Non concerné : la plateforme ne signe ni ne chiffre elle-même ses e-mails |
| 94 | Faible | `symfony/routing` | 7.4.18 | 7.4.27 | [CVE-2026-149621: RedirectController Lets the Kept Query String Choose the Host of the Redirection: Incomplete Fix for CVE-2026-133754](https://symfony.com/cve-2026-149621) (CVE-2026-149621) | Non concerné : fonction de Symfony que Laravel n'emploie pas |
| 95 | Faible | `vlucas/phpdotenv` | 5.7.0 | 5.8.1 | [Multiline values can consume excessive CPU time in vlucas/phpdotenv](https://github.com/phpdotenv/phpdotenv/security/advisories/GHSA-v37r-475v-c294) (PKSA-z26z-pvg7-6wn1) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 96 | Faible | `vlucas/phpdotenv` | 5.7.0 | 5.8.1 | [Nested variable references can consume excessive CPU time in vlucas/phpdotenv](https://github.com/phpdotenv/phpdotenv/security/advisories/GHSA-3jfq-76j9-qmgg) (PKSA-w814-cy5q-nwjc) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 97 | Non notée | `filament/actions` | 3.3.55 | 3.3.59 | [Mounted action authorization can be bypassed](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) (PKSA-tpx2-95gx-cb2w) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |
| 98 | Non notée | `filament/actions` | 3.3.55 | 3.3.58 | [CreateAction relationship data can be applied to an existing record](https://github.com/filamentphp/filament/security/advisories/GHSA-hg8c-74fp-56wv) (PKSA-1pqh-tc6v-njnt) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |
| 99 | Non notée | `filament/actions` | 3.3.55 | 3.3.58 | [Disabled action schemas can still persist submitted state](https://github.com/filamentphp/filament/security/advisories/GHSA-48v4-qfrc-cp5m) (PKSA-r75t-g5cb-68p7) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |
| 100 | Non notée | `filament/filament` | 3.3.55 | 3.3.59 | [Queued email verification may allow users to verify addresses they do not control](https://github.com/filamentphp/filament/security/advisories/GHSA-f8rw-5vfc-g5x5) (PKSA-q7p6-368s-19tg) | À corriger : touche l'inscription et la connexion des partenaires |
| 101 | Non notée | `filament/filament` | 3.3.55 | 3.3.59 | [Malformed login input can disclose registered email addresses](https://github.com/filamentphp/filament/security/advisories/GHSA-55rq-957v-cqc2) (PKSA-75ty-vbr6-frrn) | À corriger : touche l'inscription et la connexion des partenaires |
| 102 | Non notée | `filament/filament` | 3.3.55 | 3.3.57 | [Tenant name tooltips can be used for XSS](https://github.com/filamentphp/filament/security/advisories/GHSA-9f9v-vm6w-3wx6) (PKSA-xfy2-36jt-8btn) | À corriger par prudence : affichage de textes saisis par un partenaire ou un client |
| 103 | Non notée | `filament/forms` | 3.3.55 | 3.3.59 | [Hidden pivot attributes may be exposed in relationship UI state](https://github.com/filamentphp/filament/security/advisories/GHSA-qv43-q4qj-j3gv) (PKSA-4k7r-snr5-8hd7) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |
| 104 | Non notée | `filament/forms` | 3.3.55 | 3.3.59 | [Mounted action authorization can be bypassed](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) (PKSA-f4c1-zmsk-7bvz) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |
| 105 | Non notée | `filament/forms` | 3.3.55 | 3.3.58 | [Crafted repeated item keys can affect validation and disabled fields](https://github.com/filamentphp/filament/security/advisories/GHSA-p7xm-2qqv-j6pp) (PKSA-td9n-qp6m-qm98) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |
| 106 | Non notée | `filament/forms` | 3.3.55 | 3.3.56 | [FileUpload filenames with client-controlled extensions can be used for XSS](https://github.com/filamentphp/filament/security/advisories/GHSA-q2ph-j76w-c7qx) (PKSA-916y-546d-gdfz) | À corriger par prudence : affichage de textes saisis par un partenaire ou un client |
| 107 | Non notée | `filament/infolists` | 3.3.55 | 3.3.59 | [Mounted action authorization can be bypassed](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) (PKSA-3465-jx7t-h74m) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |
| 108 | Non notée | `filament/notifications` | 3.3.55 | 3.3.59 | [Notification payload processing can cause resource exhaustion](https://github.com/filamentphp/filament/security/advisories/GHSA-qx7h-xx2w-hx75) (PKSA-8gdx-rksd-rnc6) | Ralentissement ou arrêt momentané du service par une requête fabriquée ; aucune fuite de données |
| 109 | Non notée | `filament/tables` | 3.3.55 | 3.3.59 | [Mounted action authorization can be bypassed](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) (PKSA-xr2x-4r3c-vyzp) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |
| 110 | Non notée | `filament/tables` | 3.3.55 | 3.3.59 | [Hidden pivot attributes may be exposed in relationship UI state](https://github.com/filamentphp/filament/security/advisories/GHSA-qv43-q4qj-j3gv) (PKSA-c22q-2jy3-vw17) | À corriger : contrôle des droits dans les espaces partenaire et administrateur (comptes connectés seulement) |

## Autres mises à jour entraînées

La mise à jour corrective avance aussi des composants sans avis (dépendances des précédents) :

| Composant | Avant | Après |
|---|---|---|
| `anourvalar/eloquent-serialize` | 1.3.12 | 1.3.13 |
| `blade-ui-kit/blade-icons` | 1.10.1 | 1.11.0 |
| `doctrine/dbal` | 4.4.4 | 4.6.0 |
| `doctrine/deprecations` | 1.1.6 | 1.2.0 |
| `doctrine/inflector` | 2.1.0 | 2.1.1 |
| `doctrine/lexer` | 3.0.2 | 3.0.3 |
| `dragonmantank/cron-expression` | 3.6.0 | 3.6.1 |
| `egulias/email-validator` | 4.0.4 | 4.0.5 |
| `filament/support` | 3.3.55 | 3.3.62 |
| `filament/widgets` | 3.3.55 | 3.3.62 |
| `filp/whoops` | 2.18.5 | 2.19.5 |
| `guzzlehttp/promises` | 2.5.3 | 2.6.2 |
| `kirschbaum-development/eloquent-power-joins` | 4.3.3 | 4.3.6 |
| `laravel/pail` | 1.2.7 | 1.3.0 |
| `laravel/prompts` | 0.3.24 | 0.3.29 |
| `laravel/sail` | 1.68.0 | 1.72.0 |
| `laravel/serializable-closure` | 2.1.0 | 2.2.0 |
| `league/uri` | 7.8.1 | 7.10.1 |
| `league/uri-interfaces` | 7.8.1 | 7.10.1 |
| `monolog/monolog` | 3.12.0 | 3.14.0 |
| `nette/schema` | 1.3.6 | 1.4.0 |
| `nette/utils` | 4.1.5 | 4.1.6 |
| `nikic/php-parser` | 5.9.0 | 5.10.0 |
| `nunomaduro/collision` | 8.9.5 | 8.9.6 |
| `nunomaduro/termwind` | 2.4.0 | 2.4.1 |
| `openspout/openspout` | 4.32.0 | 4.33.0 |
| `paragonie/constant_time_encoding` | 3.1.3 | 3.1.5 |
| `phpunit/phpunit` | 11.5.56 | 11.5.58 |
| `ramsey/uuid` | 4.9.4 | 4.10.0 |
| `spatie/invade` | 2.1.1 | 2.2.0 |
| `spatie/laravel-package-tools` | 1.93.2 | 1.93.3 |
| `symfony/clock` | 7.4.8 | 7.4.21 |
| `symfony/console` | 7.4.19 | 7.4.27 |
| `symfony/css-selector` | 7.4.18 | 7.4.26 |
| `symfony/deprecation-contracts` | 3.7.1 | 3.8.1 |
| `symfony/event-dispatcher-contracts` | 3.7.1 | 3.8.1 |
| `symfony/finder` | 7.4.19 | 7.4.27 |
| `symfony/polyfill-intl-grapheme` | 1.41.0 | 1.44.1 |
| `symfony/polyfill-intl-idn` | 1.42.0 | 1.43.0 |
| `symfony/polyfill-intl-normalizer` | 1.42.0 | 1.43.0 |
| `symfony/polyfill-mbstring` | 1.38.2 | 1.44.1 |
| `symfony/polyfill-php80` | 1.37.0 | 1.43.0 |
| `symfony/polyfill-php83` | 1.41.0 | 1.44.1 |
| `symfony/polyfill-php84` | 1.38.1 | 1.43.0 |
| `symfony/polyfill-php85` | 1.41.0 | 1.44.0 |
| `symfony/polyfill-uuid` | 1.37.0 | 1.43.0 |
| `symfony/process` | 7.4.19 | 7.4.27 |
| `symfony/service-contracts` | 3.7.3 | 3.8.1 |
| `symfony/string` | 7.4.19 | 7.4.27 |
| `symfony/translation` | 7.4.17 | 7.4.27 |
| `symfony/translation-contracts` | 3.7.1 | 3.8.1 |
| `symfony/uid` | 7.4.17 | 7.4.26 |
| `symfony/var-dumper` | 7.4.18 | 7.4.26 |
| `symfony/polyfill-time` (nouveau) | — | 1.42.0 |

## Limites

- L'appréciation du risque est la mienne, à partir du titre de chaque avis et de l'usage du composant dans le code ; je n'ai pas tenté d'exploiter les failles.
- Les composants JavaScript (`npm`) ne font pas partie de ces 110 avis.
- Rien n'est installé sur un serveur : la mise à jour ne prendra effet qu'après fusion et déploiement, sur autorisation écrite.
