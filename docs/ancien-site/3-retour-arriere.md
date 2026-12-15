# Ancien site — procédure de modification et de retour arrière

À suivre pour **toute** modification future du site public. Rien n'est exécuté sans autorisation écrite.

## Avant la modification

1. Autorisation écrite précisant le périmètre (proposition 1 ou 2, contenus d'exemple, mentions légales).
2. Nouvelle sauvegarde complète le jour même : base (export SQL) et fichiers (archive), dans le dossier privé `devin-backups`, avec empreintes SHA-256. Copie hors de l'hébergement.
3. Contrôle de la sauvegarde : archives lisibles, import de la base sur la copie de test, sept pages rendues.
4. Relevé de l'état initial : codes HTTP, titres, balises canoniques et plan du site des sept pages.
5. Créneau de faible fréquentation ; durée prévue de l'intervention : moins de 15 minutes.

## Modification

6. Exécution de `harmoniser.php` avec les options autorisées. Le script applique toujours l'identité (nom, slogan, logo, icône) ; les options n'ajoutent que les couleurs, les contenus d'exemple et les mentions légales. Une modification limitée aux mentions légales ou aux contenus d'exemple se fait donc à la main dans l'administration, sans ce script.
7. Purge du cache s'il y en a un (aucun cache de pages relevé aujourd'hui ; Cloudflare ne sert que de DNS).
8. Contrôles : sept pages en 200, nom et logo, plan du site, `robots.txt`, formulaire de contact et module de réservation affichés, comparaison avec le relevé initial.

## Retour arrière

| Niveau | Quand | Action | Durée estimée |
|---|---|---|---|
| 1. Ciblé | un élément ne convient pas | Rétablir la valeur d'origine : titre « Hammam Luxury », slogan « My WordPress Blog », logo n° 15, favicon vide ; restaurer la révision précédente d'une page ou de l'en-tête ; sortir un contenu de la corbeille ; rétablir la palette d'origine | 5 min |
| 2. Base de données | affichage ou fonctionnement dégradé | Réimporter l'export SQL du jour (phpMyAdmin ou ligne de commande), restaurer `llms.txt`, purger le cache | 10 min |
| 3. Complet | site inaccessible | Restaurer l'archive des fichiers puis la base, purger le cache | 30 min |

- Valeurs d'origine consignées : `blogname` = Hammam Luxury ; `blogdescription` = My WordPress Blog ; `site_logo` = 15 ; `site_icon` = absent ; palette `#371025`, `#2a0400`, `#fe8578`, `#f4e0d9` ; en-tête avec `textTransform: uppercase`.
- Les fichiers ajoutés (deux images dans la médiathèque) ne gênent pas un retour arrière ; ils peuvent être supprimés ensuite.
- Après tout retour arrière : mêmes contrôles qu'à l'étape 8, puis compte rendu écrit.

## Ce qui a été testé

- Niveau 2 : la base de la sauvegarde du 15/12/2026 a été réimportée deux fois sur la copie de test (75 tables, site identique au site public).
- Niveau 3 : l'archive des fichiers a été extraite en entier et le site servi depuis cette extraction.
- Non testé : la restauration sur l'hébergement lui-même (elle écrirait sur le site public).

## Décision de retour arrière

Retour arrière immédiat, sans attendre d'accord, si une page publique ne répond plus en 200 ou si le formulaire ou le module de réservation disparaît. Dans les autres cas, signalement et attente de votre décision.
