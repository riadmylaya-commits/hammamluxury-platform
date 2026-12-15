# Ancien site — refonte de contenu sur la copie de test (proposition 2)

> Remplacé pour le design, les langues et les tests par `6-design-quatre-langues.md` ; ce document reste valable pour la sauvegarde et la désactivation de Bookly et SimplyBook.

Réalisé le 15/12/2026 sur une copie hors ligne, isolée de `staging.hammamluxury.com` et du site public. **Rien n'est appliqué au site public.**

## Sauvegarde préalable

- Base : `db-riaductd_wp599-20261215T1453Z.sql.gz`, 75 tables, SHA-256 `d42e50d0…3343f5`.
- Fichiers : `hl-wp-fichiers-20261215T1453Z.tar.gz`, 24 673 entrées, SHA-256 `332e6bd3…0ee505`.
- Conservées dans le dossier privé `devin-backups` de l'hébergement (hors zone publique) ; intégrité contrôlée, restauration faite sur la copie.

## Ce que fait `refonte/refonte.php` (après `harmoniser.php`)

| N° | Changement | Détail |
|---|---|---|
| 1 | Photographies | Neuf photographies importées et servies depuis le site (plus d'images distantes) ; sources et droits : `refonte/photos/CREDITS.md`. |
| 2 | Accueil, À propos, Soins, Réservation, Contact | Textes réécrits : uniquement ce qui existe réellement. Adresses des pages inchangées. |
| 3 | Témoignages | Page passée en brouillon et retirée du menu (faux témoignages). |
| 4 | Promesses retirées | « paiement sécurisé », « confirmation instantanée », « trois établissements », « avis authentiques ». |
| 5 | Coordonnées | Adresses et téléphone fictifs retirés ; contact par e-mail seul. |
| 6 | Bannières | Accueil : 420 px sur mobile (photo), bandeau de titre des autres pages : 91 px sur mobile, 144 px sur ordinateur. |
| 7 | Lisibilité et accessibilité | Un seul titre principal par page, texte alternatif sur toutes les images, focus visible au clavier, texte 17 px. |
| 8 | Référencement | Description rédigée pour chaque page, image de partage. |
| 9 | Sécurité | Commentaires et rétroliens fermés. En-têtes de sécurité préparés : `refonte/en-tetes-securite.htaccess` (non testables sur la copie, serveur différent). |
| 10 | Extensions désactivées | Bookly, SimplyBook, Elementor, TranslatePress, Akismet, Extendify (deux). Aucune suppression : données et réglages conservés. |

Résultats mesurés sur la copie : six pages en 200 ; `/temoignages/`, `/hello-world/`, `/sample-page/` en 404 ; aucun débordement horizontal à 390 px et 1 440 px ; page d'accueil 122 Ko de HTML contre 178 Ko ; plus aucune ressource Bookly, SimplyBook ou Elementor chargée.

## Bookly et SimplyBook

- Bookly : 34 tables, 0 rendez-vous, 0 client ; aucun code court sur les pages. Aucune dépendance.
- SimplyBook : seul usage, le module de la page Réservation, remplacé par un texte d'attente. Les réservations éventuelles sont dans le compte SimplyBook.me, pas dans WordPress.
- Risque de double réservation : réel tant que le module SimplyBook reste en ligne en parallèle de la future plateforme ; nul une fois le module retiré.
- Ordre de désactivation sur le site public (après accord écrit) : 1) contrôler dans SimplyBook.me qu'aucune réservation n'est en cours et fermer les créneaux ; 2) sauvegarde ; 3) remplacer la page Réservation ; 4) désactiver SimplyBook puis Bookly ; 5) contrôler les six pages ; 6) ne supprimer les extensions et leurs tables qu'après un mois sans incident.
- Retour arrière : réactiver l'extension (données conservées) et restaurer la révision précédente de la page.

## Traductions

Le site n'a qu'une langue active (français). Textes de référence pour les trois autres langues :

| Français | Anglais | Espagnol | Arabe |
|---|---|---|---|
| Réservez les plus beaux hammams et spas du Maroc | Book the most beautiful hammams and spas in Morocco | Reserve los hammams y spas más bellos de Marruecos | احجز أجمل الحمّامات والمنتجعات الصحية في المغرب |
| Être informé de l'ouverture | Be notified when we open | Avíseme de la apertura | أعلموني عند الافتتاح |
| Comment ça marche | How it works | Cómo funciona | كيف يعمل الموقع |
| Réglez sur place | Pay on site | Pague en el establecimiento | الدفع في عين المكان |
| Mentions légales | Legal notice | Aviso legal | إشعار قانوني |

Les versions espagnole et arabe doivent être relues par une personne dont c'est la langue. La traduction complète des pages et l'affichage de droite à gauche pour l'arabe restent à développer.

## Reste à faire avant toute application

- Compléter les mentions légales (capital, taxe professionnelle, CNDP, durée de conservation, date).
- Confirmer l'adresse `contact@hammamluxury.com` et que la boîte reçoit bien les messages.
- Confirmer la phrase « Depuis plus de dix ans… » de la page d'accueil.
- Redirections 301 de `/temoignages/`, `/hello-world/` et `/sample-page/` vers l'accueil.
- Cache de pages et mise à jour de Bookly : sans objet si Bookly est désactivé ; cache à régler sur l'hébergement.
- Formulaire de contact : non soumis pendant les essais (aucun e-mail réel).
