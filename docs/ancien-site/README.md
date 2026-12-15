# Ancien site WordPress `hammamluxury.com` — harmonisation du nom et du logo

État au 15/12/2026. **Aucune modification n'a été faite sur le site public.** Tout ce qui suit a été réalisé sur une copie de test hors ligne. L'application au site public attend une autorisation écrite distincte.

Suite de la préparation (casse, slogan, proposition vert et cuivre, contenus d'exemple, mentions légales, cohérence, Bookly et SimplyBook) : `2-preparation-detaillee.md`. Retour arrière : `3-retour-arriere.md`. Audit : `4-audit.md`.

## 1. Sauvegarde complète (15/12/2026, 04:10 UTC)

| Élément | Fichier | Taille | SHA-256 |
|---|---|---|---|
| Fichiers (24 708 entrées) | `hl-wp-fichiers-20261215T0410Z.tar.gz` | 121,4 Mo | `d066b0d6188272ba9a368940ead64f5226fe1a4dff4aabbb0551fdcf30053e7b` |
| Base de données (75 tables) | `db-riaductd_wp599-20261215T0410Z.sql.gz` | 0,4 Mo | `a827e50ea88a00d596644d95d70022a8d9dcca3da5a0d85eb54a58a86d39c206` |

- Emplacements : dossier privé `devin-backups` de l'hébergement (hors de la zone publique) et machine de travail. Les sauvegardes contiennent des identifiants et des données personnelles : elles ne sont ni dans GitHub ni dans l'archive du dossier de marque.
- Vérification : archives intègres ; **restauration complète testée** sur une copie hors ligne (75 tables importées, les sept pages, le plan du site, `robots.txt` et `llms.txt` répondent comme sur le site public).

## 2. État du site

WordPress, thème de blocs `extendable`, 14 extensions actives (dont Elementor, AIOSEO, Bookly, SimplyBook, WPForms, TranslatePress, Really Simple SSL). Sept pages publiées : `/`, `/a-propos/`, `/reservation/`, `/contact/`, `/services/`, `/temoignages/`, `/mentions-legales/`. Structure des liens `/%postname%/`. Titres SEO construits automatiquement par AIOSEO à partir du titre du site ; aucun titre ni description personnalisé par page.

## 3. Éléments à modifier (liste exhaustive)

| N° | Élément | Emplacement | Avant | Après |
|---|---|---|---|---|
| 1 | Titre du site | réglage `blogname` | Hammam Luxury | HammamLuxury |
| 2 | Texte des pages | À propos (1), Réservation (1), Services (1), Témoignages (3), Accueil (1) | Hammam Luxury | HammamLuxury |
| 3 | Logo d'en-tête et de pied de page | réglage `site_logo` | ancien pictogramme (fichier conservé) | symbole à l'arche, version fond foncé |
| 4 | Icône du navigateur (favicon) | réglage `site_icon` | aucune | icône carrée HammamLuxury |
| 5 | Nom d'expéditeur des e-mails Bookly | `bookly_email_sender_name` | Hammam Luxury | HammamLuxury |
| 6 | Service et personnel Bookly | tables `bookly_services`, `bookly_staff` | Hammam Luxury | HammamLuxury |
| 7 | Nom de société SimplyBook | `simplybook_options` | Hammam Luxury | HammamLuxury |
| 8 | Fichier `llms.txt` | racine du site | Hammam Luxury (2) | HammamLuxury |

Conséquences automatiques du n° 1, sans autre intervention : balise `<title>` des sept pages, titres Open Graph et Twitter, nom du site et de l'organisation dans les données structurées, texte alternatif du logo, titres des flux RSS.

Non modifiés : révisions des pages (historique), réglages internes d'Extendify, thème, extensions, `.htaccess`, `wp-config.php`, journaux.

## 4. Ce qui est préservé (contrôlé page par page, copie de test contre site public)

- Adresses des sept pages, liens internes, balises canoniques, plan du site (8 adresses) : identiques.
- Descriptions, directives `robots`, nombre de titres et de formulaires par page : identiques (la description d'À propos reprend le texte de la page, donc le nom corrigé).
- Seule différence SEO : le nom dans les balises de titre (« Accueil - HammamLuxury » au lieu de « Accueil - Hammam Luxury »).
- Après modification, plus aucune occurrence de « Hammam Luxury » dans les pages rendues.

## 5. Points à décider

1. **Slogan du site** : il vaut encore « My WordPress Blog » (valeur par défaut), visible dans les données de partage et les données structurées. Non modifié ; indiquer le texte souhaité.
2. **Majuscules** : le thème affiche le titre d'en-tête en capitales (« HAMMAMLUXURY ») ; le pied de page l'affiche tel quel. Possible de retirer les capitales pour afficher « HammamLuxury ».
3. **Couleurs** : le site reste dans sa palette prune et corail ; seule l'identité (nom, symbole) est harmonisée. Passer au vert et cuivre serait une refonte visuelle distincte.
4. **Contenu d'exemple** : l'article « Hello world! », la page « Sample Page » et un texte modèle dans les mentions légales sont toujours publiés. Non modifiés.
5. **Favicon** (n° 4) : c'est un ajout ; à retirer de la liste si non souhaité.

## 6. Application au site public (non faite)

`harmoniser.php` applique les huit modifications par les fonctions de WordPress ; il a été exécuté uniquement sur la copie de test. Sur autorisation écrite : nouvelle sauvegarde, exécution, purge du cache, contrôle des sept pages, retour arrière possible par restauration de la sauvegarde.

Limite de l'aperçu : copie hors ligne sans HTTPS, extension Really Simple SSL désactivée sur la copie uniquement ; les formulaires et la réservation n'y ont pas été soumis.
