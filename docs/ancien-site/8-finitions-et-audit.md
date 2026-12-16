# Ancien site — finitions et audit final (15/12/2026)

Complète `6-design-quatre-langues.md` sans le répéter. Tout a été fait sur la copie de test isolée ; rien sur le site public, l'hébergement ou la staging. Aucun e-mail réel, aucune réservation.

## 1. Ce qui a changé

| Sujet | Avant | Maintenant |
|---|---|---|
| Photographies | gommage, coupe d'eau et massages non marocains (quatre fichiers) | retirés ; trois images de décor et d'objets marocains (arcs et zellige, fontaine de Fès, plateau en laiton). Treize photographies, aucune personne visible. Droits : `refonte/photos/CREDITS.md` |
| Logo | 54 px (ordinateur), 44 px (téléphone) | 60 px et 50 px ; 56 px en pied de page |
| Textes sur téléphone | 16 px | 17 px pour les paragraphes ; pied de page éclairci et agrandi ; voile plus dense sur les bannières |
| Réservations non ouvertes | dit dans la bannière, la page Réservation et sous les étapes | en plus : bandeau en haut de toutes les pages, dans les quatre langues, avec lien vers Contact |
| Positionnement | — | nouvelle section d'accueil « Peu d'établissements, bien choisis » (le lieu, les soins, l'accord) |
| Page propriétaires | 6 arguments, 4 étapes, 3 demandes, 4 questions | ajout de « Ce que les clients voient de vous », « Ce qui reste entre vos mains », « Ce que HammamLuxury ne fait pas », 3 questions supplémentaires (7 au total). Aucun chiffre, tarif, délai ni résultat promis |
| Formulaire | erreurs en français partout | erreurs, confirmation, libellés et bouton dans la langue de la page ; mention sur l'usage des données avec lien vers la politique de confidentialité |
| Anti-spam | jeton et délai minimal de WPForms, champs pièges | en plus : cinq envois par heure et par adresse IP, deux liens au plus par message |
| Destinataire du formulaire | `admin@hammamluxury.com` | `contact@hammamluxury.com` (voir partie 4) |
| Boutons | arrondis complets | angles de 12 px, comme la plateforme |
| Plateforme (code, non déployé) | titres en Georgia, titre d'accueil « Trouvez votre hammam, spa ou massage » | titres en Marcellus et texte en Inter servis localement, titre d'accueil = slogan officiel en français et en anglais |

## 2. Traductions

Relecture complète des trois catalogues par moi (pas par une personne dont c'est la langue : cette relecture reste nécessaire pour l'espagnol et l'arabe).

- Anglais : aucune correction.
- Espagnol, quatre corrections : « Pague allí » → « Pague en el establecimiento » ; « allí mismo » → « en el propio lugar » ; « en pocos gestos » → « con unos pocos toques » ; « en un solo momento » → « en una sola sesión ».
- Arabe, quatre corrections : « موثوقة » (dignes de confiance) → « جرى التحقق منها » (vérifiés), pour ne pas promettre plus que le français ; « إشعار قانوني » → « البيانات القانونية » ; « مخاطَب » → « جهة اتصال ».
- Sens de lecture arabe : `lang="ar"` et `dir="rtl"` sur les huit pages, aux trois largeurs (24 mesures) ; menu, bandeau, cartes, listes, questions et pied de page alignés à droite ; « HammamLuxury » et l'adresse électronique restent de gauche à droite.
- Points à soumettre au relecteur arabe : choix de « سبا » ou « منتجع صحي », « الزبناء » (usage marocain), « عين المكان ».

## 3. Preuves

| Contrôle | Résultat | Fichier |
|---|---|---|
| 32 pages × ordinateur, tablette, téléphone | 96 captures ; 0 débordement, 0 image cassée ou sans texte alternatif, 0 erreur, 0 requête externe, un seul h1 par page | `mesures.json`, `env/` |
| Liens, menus, boutons | 32 adresses internes, toutes valides, aucune anomalie de langue | `liens.log` |
| Formulaire, quatre langues | champ vide et adresse invalide refusés avec message traduit ; envoi complet confirmé dans la langue | `form.log` |
| Anti-spam | envoi trop rapide refusé (message en arabe) ; trois liens refusés (message en espagnol) ; champs pièges remplis : aucun message émis ; refus à partir du sixième essai de l'heure (message en français) ; envoi direct sans jeton refusé | `spam.log` |
| Messages | tous interceptés dans un fichier, aucun envoyé | — |
| Plateforme | essais `SiteFlowTest` et `SecurityHeadersTest` réussis (11) | contrôles de la PR |

## 4. Adresses `contact@` et `admin@`

Constat : `contact@hammamluxury.com` est une redirection (pas une boîte), dont la réception réelle n'a pas été testée ; `admin@hammamluxury.com` est l'adresse d'administration du site et l'expéditeur de ses messages.

Solution proposée, un rôle par adresse :

| Adresse | Rôle | Publiée |
|---|---|---|
| `contact@hammamluxury.com` | seule adresse visible : site, formulaire, réponses aux clients et aux établissements | oui |
| `admin@hammamluxury.com` | technique : compte administrateur, alertes, expéditeur des messages automatiques | jamais |

Conditions :
1. Vous envoyez un message d'essai à `contact@` depuis une autre adresse et vérifiez où il arrive.
2. S'il arrive : rien d'autre à faire, la copie est déjà réglée ainsi.
3. S'il n'arrive pas : soit corriger la redirection, soit créer une vraie boîte `contact@` (comprise dans l'hébergement, sans frais). Les deux se font sur l'hébergement, donc avec votre accord écrit.
4. Pour répondre depuis `contact@` : l'ajouter comme adresse d'envoi dans la messagerie où arrivent les messages.

Mise à jour du 15 décembre 2026 : les étapes ci-dessus sont remplacées par la migration vers Namecheap Private Email (`docs/messagerie-dns.md`). `admin@` n'est jamais affichée ; le formulaire écrit à `contact@` avec `no-reply@` comme expéditeur automatique.

## 5. Audit sous cinq regards

Seuls les points restants sont listés.

**Client**
- Compris dès l'arrivée : bandeau, bannière, page Réservation. Aucun bouton ne laisse croire qu'on peut réserver.
- Reste : aucun établissement à voir, donc peu de raisons de revenir ; le formulaire sert de liste d'attente manuelle, sans inscription automatique.
- Reste : les cartes Gommages, Massages et Rituels montrent un décor, pas le soin.

**Propriétaire**
- Il sait ce qu'il garde (tarifs, disponibilités, encaissement, photographies) et ce que la plateforme ne fait pas.
- Reste : les conditions commerciales ne sont pas affichées (volontairement : « communiquées par écrit ») ; un propriétaire peut vouloir un ordre de grandeur avant d'écrire.
- Reste : pas d'exemple de fiche à montrer tant qu'aucun établissement n'a donné son accord ; contact par e-mail seulement.

**UX / UI**
- Navigation : menu court, une action principale par page, boutons d'au moins 48 px de haut.
- Reste : sur téléphone, le choix de langue est en bas de page et dans le menu, pas dans l'en-tête.
- Reste : l'accueil est long sur téléphone (sept sections).

**SEO**
- En place : un h1, titre et description propres à chaque page et à chaque langue, adresse canonique, hreflang croisés, textes alternatifs.
- Reste : contenu peu abondant tant qu'il n'y a pas de fiches ; aucune donnée structurée d'organisation ; Search Console non vérifiée (accès nécessaire).
- L'aperçu est volontairement exclu de l'indexation (en-tête et `robots.txt`) ; à ne pas reporter sur le site public.

**Sécurité**
- En place : en-têtes `nosniff`, `SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy` ; XML-RPC fermé ; liste des utilisateurs refusée ; commentaires fermés ; sept extensions désactivées.
- Reste : `readme.html` de WordPress accessible ; pas de politique de sécurité du contenu (CSP) ; HSTS et cache à régler sur l'hébergement.
- Reste : la limite d'envois repose sur l'adresse IP ; derrière Cloudflare, il faudra lire l'adresse du visiteur transmise par Cloudflare, sinon tous les visiteurs partagent le même compteur.
- Reste : extensions désactivées mais toujours présentes sur le disque (Bookly a une version de retard) ; à supprimer après la période de retour arrière.

## 6. Reste à développer

- Plateforme : espagnol et arabe (elle n'a que le français et l'anglais).
- Site vitrine, à la mise en ligne : lecture de l'adresse du visiteur derrière Cloudflare, blocage de `readme.html`, cache, HSTS.
- Photographies de soins : à remplacer par celles des établissements dès leurs accords.
