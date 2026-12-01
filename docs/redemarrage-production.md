# Redémarrage sécurisé du serveur de production

État relevé le 01/12/2026 01:42 UTC (lecture seule) : noyau actif `6.8.0-149`, noyau installé `6.8.0-151`,
`/var/run/reboot-required` présent, serveur en marche depuis 5 jours. Services activés au démarrage :
nginx, MariaDB, supervisor (`hl-queue`), php8.3-fpm, cron, fail2ban.

Le compte `hl-devin` n'a pas le droit de redémarrer. Le redémarrage est lancé soit par le compte root,
soit depuis la console de l'hébergeur (bouton « Redémarrer », arrêt propre).

## Avant (15 min, site ouvert)
1. Autorisation écrite de Fatima, créneau après 21 h (heure du Maroc).
2. `sudo -n /opt/hl-ops/diagnostic-root-minimal.sh` : version, 6 fiches, 0 demande, 38 migrations notés.
3. `sudo -n /opt/hl-ops/prep-sauvegarde.sh` : sauvegarde externe chiffrée (base + fichiers) ; noter les deux identifiants.
4. Vérifier que la sauvegarde du jour est marquée « vérification OK ».
5. Accès de secours : console de l'hébergeur ouverte et testée (connexion), avant de lancer quoi que ce soit.

## Redémarrage (interruption estimée : 1 à 3 min ; prévoir 10 min)
6. `php artisan down` (page de maintenance) — facultatif tant qu'aucune fiche n'est publiée.
7. root : `systemctl reboot` (ou bouton de la console de l'hébergeur).

## Après (10 min)
8. SSH répond ; `uname -r` = `6.8.0-151-generic` ; `/var/run/reboot-required` absent.
9. `systemctl is-active nginx mariadb supervisor php8.3-fpm cron fail2ban` : tous `active`.
10. `supervisorctl status hl-queue` : `RUNNING`.
11. `sudo -n /opt/hl-ops/diagnostic-root-minimal.sh` : mêmes chiffres qu'à l'étape 2.
12. `php artisan up` si la maintenance a été posée ; `https://prod.hammamluxury.com/fr` répond 200 ; pare-feu (`ufw status`) actif.
13. Le lendemain : sauvegarde de 3 h 15 et vérification de 7 h 15 UTC présentes dans le journal.

## Récupération
- Le serveur ne répond pas après 10 min : console de l'hébergeur → voir l'écran de démarrage ; redémarrer sur le noyau
  précédent (`6.8.0-149`, conservé, menu GRUB « Advanced options »).
- Un service ne démarre pas : `systemctl status <service>`, `journalctl -u <service> -b` ; relancer ; le code et la base ne sont pas modifiés par un redémarrage.
- Base ou fichiers endommagés (improbable) : restauration depuis la sauvegarde de l'étape 3 (`docs/sauvegardes.md`).
- Dernier recours : image du serveur (« snapshot ») chez l'hébergeur, à prendre avant l'étape 7 si l'offre l'inclut sans frais ; sinon ne pas en créer sans accord (frais possibles).

## Fausse alerte « file d'envoi arrêtée »
Correctif : `deploy/monitor/hl-monitor.sh` (commit `bafc5b7`), second contrôle de `hl-queue` après 20 s. Testé sur la staging.
Installation en production (root, aucune interruption, 2 min) : copier le fichier vers l'emplacement installé par `deploy/monitor/install.sh`,
`bash -n` sur le fichier, lancer une fois à la main, vérifier qu'aucune alerte ne part. Retour arrière : remettre le fichier précédent (copie `.bak` faite avant).
