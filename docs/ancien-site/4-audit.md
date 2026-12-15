# Ancien site — audit en lecture seule (15/12/2026)

Aucune modification, aucune tentative de connexion. Sources : pages publiques, sauvegarde du 15/12/2026.

## Mises à jour

| Composant | Installé | Dernière version | État |
|---|---|---|---|
| WordPress | 7.2 | 7.2 | à jour ; mises à jour automatiques actives |
| Bookly | 29.1 | 29.2 | une version de retard |
| Autres extensions (12) | — | — | à jour |
| Thème Extendable | 2.2.3 | non vérifié | — |

Version de PHP de l'hébergement : non relevée.

## Sécurité

| Point | Constat | Niveau |
|---|---|---|
| HTTPS | redirection 301 de HTTP vers HTTPS | correct |
| Fichiers sensibles (`.env`, `.git`, sauvegardes de configuration, journaux) | accès refusé (403) | correct |
| Liste des utilisateurs | bloquée (API et `?author=1`) | correct |
| `xmlrpc.php` | bloqué | correct |
| Connexion | Loginizer actif ; édition de fichiers désactivée | correct |
| Compte | un seul compte, administrateur, dont l'identifiant semble générique | à renforcer : identifiant non devinable, double authentification |
| En-têtes de sécurité | ni HSTS, ni `X-Frame-Options`, ni `X-Content-Type-Options`, ni `Referrer-Policy`, ni CSP | à ajouter |
| `readme.html`, `license.txt` | accessibles | mineur : à supprimer |
| Commentaires | ouverts à tous, sans modération préalable ; 5 indésirables en attente ; Akismet sans clé | à fermer |
| Journaux d'erreurs | 28 fichiers `error_log` (2,2 Mo), 5 295 entrées dans celui de la racine, surtout des avertissements PHP répétés ; 467 erreurs fatales d'Extendify en juillet 2026 | à examiner ; non accessibles au public |
| `.htaccess.bk` à la racine | ancienne copie, accès refusé | mineur |

## Extensions et thèmes inutilisés

| Élément | Constat | Recommandation |
|---|---|---|
| Elementor | actif, aucune page ne l'utilise | désactiver puis supprimer |
| Bookly | actif, affiché nulle part, 0 rendez-vous | désactiver puis supprimer |
| TranslatePress | actif, une seule langue | désactiver, ou ajouter une langue |
| Akismet | actif, sans clé | configurer ou supprimer |
| WP Headers and Footers | actif, aucun code inséré | supprimer |
| Extendify, NC Extendify, Softaculous Pro | assistants d'installation | supprimer après la mise en forme |
| Loginizer et Loginizer Security | deux extensions du même éditeur | vérifier laquelle est nécessaire |
| Thèmes Ipsum, Twenty Twenty-Three, -Four, -Five | inactifs | n'en garder qu'un en secours |

Chaque suppression est à tester d'abord sur la copie. Les extensions occupent 287 Mo sur l'hébergement.

## Référencement

| Point | Constat |
|---|---|
| Titres | « Page - Hammam Luxury » ; pas de titre rédigé pour l'accueil |
| Descriptions | générées automatiquement à partir du début de la page, aucune rédigée |
| Titres de niveau 1 | trois sur l'accueil (un seul attendu) |
| Images | 16 sur 19 sans texte alternatif sur l'accueil |
| Plan du site | contient « Hello world! », « Sample Page », la catégorie par défaut et une image technique de WPForms |
| Balises canoniques, `robots.txt`, données structurées | présentes et cohérentes |
| Langues | français seul ; pas de version anglaise |
| Contenu | textes de modèle, avis fictifs, coordonnées fictives (voir `2-preparation-detaillee.md`, § 6) |
| Mentions légales | modèle vierge publié |

Non vérifié : positions, indexation et liens entrants (accès à Google Search Console nécessaire).

## Performances

| Mesure (une requête, depuis mon serveur) | Valeur |
|---|---|
| Délai de réponse de l'accueil | 3,0 s |
| Délai de réponse de Réservation, Contact | 1,1 s |
| Page d'accueil | 178 Ko de HTML, 28 scripts, 15 feuilles de style, 19 images dont une seule en chargement différé |
| Cache de pages | aucun en-tête de cache relevé |

- Causes probables : absence de cache de pages et extensions actives inutilisées.
- Pistes : cache de pages (LiteSpeed), suppression des extensions inutilisées, chargement différé des images.
- Limite : mesure ponctuelle, sans outil de laboratoire ni données de visiteurs réels.
