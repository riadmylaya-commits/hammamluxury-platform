# HammamLuxury — essais de charge (copie isolée)

Ces essais se font sur une copie isolée : base séparée `hl_charge`, serveur local `127.0.0.1:8097`, données fictives, aucun e-mail envoyé. Ils ne touchent ni le site public, ni l'hébergement, ni la staging.

## Lancer

```bash
bash docs/charge/essai-charge.sh            # paliers 6, 20, 50, 100, 300
bash docs/charge/essai-charge.sh 6 20       # paliers choisis
```

Résultats dans `storage/app/charge/` (`lecture.jsonl`, `ecriture.jsonl`), non versionnés.

Les paliers s'ajoutent : la base garde les établissements du plus grand palier déjà lancé. Pour remesurer un palier plus petit, vider d'abord la base `hl_charge` (`php artisan migrate:fresh` avec `DB_DATABASE=hl_charge`).

## Ce qui est mesuré

| Essai | Contenu |
|---|---|
| Lecture | 5 puis 20 visiteurs simultanés pendant 30 secondes : accueil, recherche, fiche d'un établissement au hasard, page de réservation |
| Écriture | 12 demandes de réservation simultanées sur le même créneau, pour trois cabines : trois acceptées exactement, sinon surréservation |

Chaque établissement fictif a deux types de ressources, quatre ressources, trois soins, dix photographies et trente réservations réparties sur trente jours.

## Garde-fous

- `hl:load-seed` refuse toute base dont le nom ne finit pas par `_charge`, et tout environnement autre que local ou test (test automatique `LoadSeedGuardTest`).
- `essai-charge.sh` vérifie que la base active est `hl_charge` avant toute écriture, et refuse de partir si la configuration est mise en cache (ses réglages d'isolement seraient ignorés).
- `charge.py` refuse toute adresse autre que `127.0.0.1`.
- Les e-mails sont rendus en mémoire puis jetés ; aucune file d'attente n'est alimentée.
- Cache et sessions sont placés dans la base isolée ; le script ne vide aucun cache.

## Résultats du 17/12/2026 (machine de travail : 2 processeurs, serveur de développement PHP à 4 processus)

Temps en millisecondes : médiane / 95 % des requêtes. Aucune erreur à aucun palier.

| Établissements | Visiteurs | Requêtes par seconde | Accueil | Recherche | Fiche | Réservation |
|---|---|---|---|---|---|---|
| 6 | 5 | 40,9 | 122 / 206 | 129 / 201 | 120 / 183 | 102 / 154 |
| 6 | 20 | 48,0 | 426 / 572 | 454 / 589 | 437 / 572 | 414 / 543 |
| 20 | 5 | 44,0 | 89 / 164 | 151 / 275 | 90 / 177 | 78 / 149 |
| 20 | 20 | 52,1 | 322 / 527 | 470 / 650 | 410 / 591 | 318 / 509 |
| 50 | 5 | 33,2 | 97 / 158 | 300 / 455 | 96 / 155 | 84 / 141 |
| 50 | 20 | 44,8 | 359 / 575 | 573 / 1 025 | 407 / 778 | 340 / 548 |
| 100 | 5 | 41,1 | 78 / 136 | 240 / 378 | 75 / 143 | 68 / 126 |
| 100 | 20 | 39,7 | 339 / 708 | 672 / 1 147 | 517 / 926 | 364 / 676 |
| 300 | 5 | 38,8 | 83 / 143 | 263 / 431 | 83 / 152 | 71 / 124 |
| 300 | 20 | 44,7 | 364 / 574 | 588 / 1 021 | 401 / 800 | 345 / 533 |

Écriture : trois demandes acceptées et neuf refusées sur douze, à 6, 20, 50, 100 et 300 établissements. Au palier 6, le premier passage a donné zéro acceptée parce que le créneau tiré au hasard était déjà complet après un essai précédent ; le tirage couvre maintenant 300 jours et l'essai refait à la main a donné trois acceptées.

## Lecture des résultats

- Accueil, fiche et page de réservation ne ralentissent pas quand le nombre d'établissements passe de 6 à 300.
- La recherche ralentit jusqu'à 50 établissements, puis reste stable jusqu'à 300.
- Le débit plafonne vers 40 à 50 requêtes par seconde : c'est la limite des deux processeurs de la machine de travail, qui fait tourner à la fois le serveur, la base et les visiteurs simulés. Ces chiffres ne sont pas la capacité du serveur réel.
- Non mesuré : espaces partenaire et administrateur connectés, envoi réel d'e-mails, file d'attente, photographies servies par le serveur web, cache Cloudflare.

## Avant le lancement commercial

Refaire l'essai sur la staging, sur accord écrit : mêmes scénarios, données fictives créées puis supprimées, e-mails désactivés. Le script actuel refuse volontairement toute cible autre que la copie locale ; une variante pour la staging sera écrite au moment de cet accord.
