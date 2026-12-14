# Logo HammamLuxury — historique de création, licences et preuves de validation

Dossier de preuve conservé dans le dépôt privé. Il ne contient aucune donnée personnelle (ni nom du représentant légal, ni CIN, ni coordonnées).

## 1. Historique

| Date (UTC) | Événement | Preuve |
|---|---|---|
| Décembre 2026, au plus tard le 13/12 | Propositions de logo produites par Devin (agent logiciel de Cognition AI) sur instructions de la propriétaire : nom de la marque, univers du hammam marocain, vert profond et cuivre | Session Devin `5e8883e9ef6647988c93f2fbf4b74513` |
| 13/12/2026 00:28 | Emplacements du logo préparés sur le site, les espaces et les e-mails | Commit `806592a` |
| 13/12/2026 15:25 | Logo n° 5 intégré (H sous une arche marocaine, étoile à huit branches) | Commit `0f36a71` |
| 13/12/2026 17:15 | Validation écrite de la propriétaire | Message cité au point 3 |
| 13/12/2026 17:16 | Fichiers sources définitifs ajoutés dans `design/logo` | Commit `05789e7` |
| 13/12/2026 17:39 | Fusion dans la branche principale | Commit `3a12cd3` (PR #70) |
| 13/12/2026 18:43 | Validation définitive du logo et des couleurs | Message cité au point 3 |
| 13/12/2026 18:45 | Cuivre éclairci `#e2a36c`, réservé aux versions sur fond foncé ; dessin, couleurs de référence et fichiers de dépôt inchangés | Commit `2c9ec4c` (PR #73) |
| 14/12/2026 | Sur demande de la propriétaire, cuivre des versions sur fond foncé ajusté en `#e9b07e` (contraste 5,0 sur le vert, 4,7 au point le plus clair du bandeau ; seuil visé 4,5) ; dessin, couleurs de référence et fichiers de dépôt inchangés | PR #73 |

## 2. Mode de création

- Le symbole est tracé par le programme `generateur.py` (fonction `m5`), qui décrit directement des formes vectorielles : arcs, segments, étoile. Aucune image, photographie, banque d'images ou modèle de tiers n'a été importé.
- Aucune personne physique n'a dessiné le logo à la main ; il a été produit par un outil automatique, sur les instructions et le choix de la propriétaire.
- Le nom est composé en Cormorant Garamond, graisse 600, puis converti en tracés : aucun fichier de police n'est nécessaire pour afficher le logo.
- Régénération : `python3 design/logo/generateur.py` (voir `LISEZ-MOI.md`).

## 3. Validations écrites de la propriétaire (session Devin, heure du Maroc)

- 13/12/2026 18:15 : « Je valide officiellement le logo n° 5, avec le H et l'arche marocaine, en vert profond et cuivre, comme identité visuelle définitive de HammamLuxury. »
- 13/12/2026 19:43 : « Je valide définitivement le choix du logo numéro 5 avec l'arche marocaine, ainsi que les couleurs vert profond, cuivre et crème. »

## 4. Licences et droits

| Élément | Source | Droits |
|---|---|---|
| Police Cormorant Garamond | `polices/CormorantGaramond-VF.ttf`, licence dans `polices/OFL.txt` | SIL Open Font License 1.1 : usage commercial autorisé, y compris dans un logo |
| Dessin (symbole, composition) | Produit par Devin | Conditions d'utilisation de la plateforme Cognition (`cognition.com/legal/platform-terms-of-service`, version consultée le 13/12/2026, article 3.1) : cession au client de tous les droits sur les résultats produits |
| Éléments de tiers | Aucun | — |

Limites à connaître :
- les conditions de Cognition ne garantissent ni l'unicité du résultat ni l'absence de droits de tiers ;
- la protection par le droit d'auteur d'un dessin produit par un outil automatique est incertaine ; la protection recherchée est celle de la marque ;
- si le compte Devin n'est pas au nom de la société, une cession du titulaire du compte à la société est prévue dans le projet d'attestation.

## 5. Contenu de ce dossier

| Fichier | Contenu |
|---|---|
| `EMPREINTES-SHA256.txt` | Empreintes de tous les fichiers du logo, du programme et de la police, à la date du 13/12/2026, version sur fond foncé au cuivre éclairci comprise |
| `attestation-creation-projet.md` | Projet d'attestation de création, sans donnée personnelle ; l'original signé reste hors du dépôt |

Contrôle des empreintes, depuis `design/logo` : `sha256sum -c preuves/EMPREINTES-SHA256.txt`.
