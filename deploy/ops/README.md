# deploy/ops — scripts d'intervention sur la production (exécution uniquement sur accord écrit par phase)

Ces scripts ne modifient pas l'application par eux-mêmes : chacun s'arrête si le fichier d'accord `/root/ACCORD-PHASE-<n>` est absent. Ils sont destinés à être copiés par la propriétaire dans `/opt/hl-ops/` (dossier root, non modifiable par l'utilisateur d'intervention) : la présence d'un script dans ce dossier vaut accord pour la phase correspondante.

| Script | Phase | Effet | Interdits codés |
|---|---|---|---|
| `diagnostic-sans-root.sh` | — | relevé sans privilèges (compte d'intervention) : charge, disque, services, site | — |
| `diagnostic-root-minimal.sh` | — | quatre lectures root : commit déployé, comptes de 4 tables, présence des dossiers de sauvegarde, version restic ; aucun secret | — |
| `phase1-sauvegarde-externe.sh` | 1 | sauvegarde locale complète, dépôt restic chiffré sur le sous-compte Storage Box `hl-prod`, première sauvegarde, vérification | migrate, git dans /var/www, redémarrage, écriture en base, DNS |
| `phase1-test-restauration.sh` | 1 (staging) | restauration dans une base isolée puis suppression ; staging contrôlée identique | — |
| `export-staging-nettoye.sh` | 3 (staging) | export des 6 fiches sans demandes de test ni jobs | — |
| `phase2-code-et-base.sh` | 2 | redémarrage noyau, code `main`, migrations sur base vide, `.env` complété, release | DNS, WordPress, e-mails, HL_NOINDEX, HL_BILLING_* |
| `phase3-import-donnees.sh` | 3 | import des 6 fiches depuis l'export, sommes de contrôle | écrasement d'une base non vide |
| `deploiement-d155c5a.sh` | mise à jour | passe la production de `1afc6f6` à `d155c5a` (empreinte `25534c7b…`), données conservées : sauvegarde externe, maintenance, copie de la base rechargée et comparée table par table, code, 2 migrations d'ajout, contrôles avant réouverture | publication d'une fiche, facturation, modification de `.env`, suppression de données, redémarrage |
| `retour-arriere-code.sh` | mise à jour | remet l'ancien code **sans restaurer la base** : réservations, comptes et notifications reçus depuis le déploiement conservés ; aucune migration annulée | restauration ou vidage de la base, modification de `.env` |

Utilisateur d'intervention recommandé : `hl-devin` (clé SSH restreinte, expiration), `sudo` limité à des scripts **nommés individuellement** dans `/etc/sudoers.d/hl-devin` (un par phase, ajouté par la propriétaire après accord écrit) ; journal dans `/var/log/auth.log` et `/root/phase-<n>-<date>.log`.


Installation d'un script : téléchargement, **vérification SHA-256 bloquante** (`sha256sum -c`), copie en `0500` dans `/opt/hl-ops/`, puis `chattr +i` (immuable : toute modification exige `chattr -i` par root = nouvelle validation).

## Mise à jour vers d155c5a (scripts préparés, non installés)

- `deploiement-d155c5a.sh CONFIRMER` s'arrête **avant toute modification** si : version installée ≠ `1afc6f6`, fiches ≠ 31, 34, 35, 36, 37, 38, fiche non brouillon / non référencée, facturation activée (base ou `.env`), empreinte du contenu téléchargé ≠ `25534c7b1ad8e876ac8eb84890bd59859d6999cd`, sauvegarde externe en échec.
- Après la mise en maintenance, tout échec laisse le site en maintenance et affiche la commande de retour arrière.
- Contrôles avant réouverture : 0 migration en attente, +2 migrations exactement, nombre de lignes **et empreinte SHA-256 du contenu** identiques pour toutes les tables de données (seules trois colonnes ajoutées sont admises), commissions / factures / paiements / facturation à zéro en base et vus par l'application, e-mail de contrôle accepté par le serveur d'envoi, état des six fiches identique, facturation désactivée, `.env` inchangé (somme de contrôle), tâche `hl:expire-waiting` planifiée, file d'envoi en marche. Puis pages publiques, connexion Admin et partenaire en 200, fiche brouillon en 404, en-tête noindex.
- Deux étapes : `deploiement-d155c5a.sh CONFIRMER` s'arrête en maintenance après l'e-mail de contrôle (marqueur `/root/deploiement-en-attente`) ; `deploiement-d155c5a.sh ROUVRIR` recontrôle les données puis rouvre, uniquement après confirmation de réception de l'e-mail par la propriétaire. `retour-arriere-code.sh` efface le marqueur.
- `retour-arriere-code.sh <dossier> CONFIRMER` compare comptes, fiches, réservations, notifications avant et après : tout écart laisse le site en maintenance.
- `retour-arriere.sh` (ancien) **restaure la base** : retiré définitivement, avec `deploiement-code.sh` et `six-fiches.sh`, par `installation-scripts.sh` (reprise possible en le relançant ; `ANNULER-DROITS <archive>` remet les droits d'origine) (fichiers supprimés, droits sudo retirés, copie d'archive en droits 000).
- Verrou commun `/run/lock/hl-intervention.lock` : un déploiement et un retour arrière ne peuvent pas tourner en même temps.
- Base temporaire de contrôle : nom `hl_controle_<14 chiffres>`, refus si une telle base existe déjà, supprimée seulement si le script l'a créée, absence vérifiée ensuite.
- `retour-arriere-code.sh` s'arrête avant tout changement de code si la maintenance n'est pas effective (503 constaté) ou si la file d'envoi n'est pas arrêtée ; il compare l'empreinte du contenu de toutes les tables avant / après ; si un contrôle HTTP échoue après la réouverture, il remet le site en maintenance.
- Pendant les comparaisons de contenu : maintenance constatée (503 + marqueur `storage/framework/down`, qui suspend le planificateur), file d'envoi arrêtée, aucune commande `artisan` en cours ; la file n'est relancée qu'après la dernière comparaison.
- `sommes-de-controle.sh` (lecture seule) : empreinte, propriétaire, droits et verrou des fichiers réellement installés.
- Répétition du 24/11 : `essais` A1–A10 (arrêts préalables), B1–B2 (contenu modifié détecté, retour arrière), C1–C3 (déploiement), D1–D5 (retour arrière et ses arrêts).
- Répétition du 23/11 hors production (copie des six fiches de production, commandes système simulées : sudo, supervisor, fail2ban, sauvegarde externe) : arrêts préalables constatés, déploiement réussi, puis retour arrière avec une réservation et un compte créés entre-temps, tous deux conservés.
- `diagnostic-root-complet.sh` n'affiche plus la valeur de `HL_DEMO_PASSWORD` (seulement « défini » ou « absent »).

## Déploiement unique de l'étape 3 (scripts préparés, non installés)

- `deploiement-etape3.sh CONFIRMER` puis `ROUVRIR` : même déroulé et mêmes arrêts que `deploiement-d155c5a.sh`, de `1afc6f6` à la branche `main` de GitHub **si son contenu a l'empreinte `81f5fe172d8445820b6d859f19458bb7eef7c54e`** (PR #68 et #69 fusionnées, sans autre changement) ; 3 migrations d'ajout exactement (`support_requests`, `last_minute_requests`, `partner_commission_periods`). Toute modification du code après le 01/12/2026 change l'empreinte : le script et son installateur doivent alors être régénérés.
- Depuis le 07/12/2026 : empreinte de contenu attendue `140c331a22abc78a96b33c6fe83d395489e7610b` (version `aa45467` de la PR #69). L'installateur télécharge `deploiement-etape3.sh` et `hl-monitor.sh` depuis le commit `337043b2dd686d88d95fa65187b5fd9113738887` (adresse immuable, plus depuis la branche) ; il doit lui-même être téléchargé par l'adresse de son propre commit. `installation-etape3.sh VERIFIER` relit en lecture seule ce qui est installé. L'installateur ne redémarre jamais le serveur : `reboot` est une commande séparée, saisie après autorisation écrite de la propriétaire. Versions de retour arrière conservées : `b1190c0`, `cfa7ede`.
- Depuis le 07/12/2026 (seconde mise à jour) : empreinte de contenu attendue `2982694861ce740cafc8cc705337f8d279cb9238` (version `04549cc` de la PR #69) ; l'installateur télécharge les scripts depuis le commit `613e3a56f129ee8a7d7d30bd2f90e9755b2efc79`. Versions de retour arrière conservées : `b1190c0`, `cfa7ede`, `aa45467`.
- Depuis le 07/12/2026 (troisième mise à jour) : empreinte de contenu attendue `22e6758374a83c8b821ba7d5c62fe58075dfd00a` (version `2a83ce9` de la PR #69) ; l'installateur télécharge les scripts depuis le commit qui porte cette empreinte (adresse immuable inscrite dans `installation-etape3.sh`). Versions de retour arrière conservées : `b1190c0`, `cfa7ede`, `aa45467`, `04549cc`.
- `installation-etape3.sh [SURVEILLANCE]` (mode de secours de l'hébergeur) : dépose le script, remplace `deploiement-d155c5a.sh` dans les droits de `hl-devin`, archive l'ancien ; `SURVEILLANCE` installe aussi `deploy/monitor/hl-monitor.sh` (copie `.bak`). `ANNULER <archive>` remet l'état d'origine. N'exécute aucun déploiement.
- Retour arrière inchangé : `retour-arriere-code.sh <dossier> CONFIRMER` (code `1afc6f6`, base conservée, les trois migrations restent en place).
- Répétition du 01/12 hors production (`essais3.sh`) : arrêt si la fusion n'est pas faite, déploiement + réouverture, retour arrière après réouverture (compte créé entre-temps conservé), retour arrière depuis l'attente, pages de l'ancien code en 200 sur la base migrée.
