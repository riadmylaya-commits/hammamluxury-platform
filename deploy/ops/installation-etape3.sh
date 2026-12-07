#!/usr/bin/env bash
# INSTALLATION DU SCRIPT DE DÉPLOIEMENT UNIQUE DE L'ÉTAPE 3 (mode de secours de l'hébergeur, disque du serveur monté dans /mnt).
# Télécharge deploiement-etape3.sh, vérifie son empreinte, le dépose dans /opt/hl-ops (root, exécution seule, non modifiable), remplace dans
# les droits du compte hl-devin l'ancien deploiement-d155c5a.sh par deploiement-etape3.sh et archive l'ancien script.
# Avec l'argument SURVEILLANCE : installe aussi le correctif de la fausse alerte « file d'envoi » (copie .bak de l'ancien fichier conservée).
# Avec l'argument VERIFIER : relit en lecture seule ce qui est installé (empreintes, droits, protections), sans rien modifier.
# N'EXÉCUTE AUCUN DÉPLOIEMENT ET NE REDÉMARRE PAS LE SERVEUR : le redémarrage est une commande séparée, saisie après autorisation écrite.
# Les fichiers sont téléchargés depuis un commit Git précis (adresse immuable), jamais depuis une branche.
# Ne touche ni au site, ni à la base, ni à .env, ni au compte root, ni au démarrage du serveur.
# Relançable : chaque étape constate l'état réel avant d'agir. Retour : installation-etape3.sh ANNULER <dossier d'archive>.
set -euo pipefail
M=/mnt; OPS=$M/opt/hl-ops; SUD=$M/etc/sudoers.d/hl-devin; MON=$M/usr/local/sbin/hl-monitor.sh
U=https://raw.githubusercontent.com/riadmylaya-commits/hammamluxury-platform/613e3a56f129ee8a7d7d30bd2f90e9755b2efc79/deploy
H_DEP=cb000ba4b7de98d0ad2495d5e32238f887390e4727e814cf91aa6c9a73b61959
H_MON=12319bfeb920e22bea8909597d9425b3924593c97a877ac72814089d8f74aee8
DROITS='Defaults:hl-devin !requiretty, log_output\nhl-devin ALL=(root) NOPASSWD: /opt/hl-ops/diagnostic-root-minimal.sh, /opt/hl-ops/diagnostic-root-complet.sh, /opt/hl-ops/sommes-de-controle.sh, /opt/hl-ops/prep-sauvegarde.sh, /opt/hl-ops/prep-test-restauration.sh, /opt/hl-ops/recette.sh, /opt/hl-ops/deploiement-etape3.sh, /opt/hl-ops/retour-arriere-code.sh\n'
mountpoint -q $M || mount /dev/sda1 $M
grep -q '^hl-devin:' $M/etc/passwd; [ -d "$OPS" ]; [ -f "$SUD" ]; [ -f "$OPS/retour-arriere-code.sh" ]
valide() { chroot $M /usr/sbin/visudo -cf "/etc/sudoers.d/$1"; }

if [ "${1:-}" = ANNULER ]; then
    A="${2:-}"; [[ "$A" =~ ^$M/root/installation-etape3-[0-9]{8}-[0-9]{6}$ ]] && [ -s "$A/sudoers.hl-devin.avant" ] || { echo "dossier d'archive invalide"; exit 2; }
    chattr -i "$SUD" 2>/dev/null || true; install -m 440 -o 0 -g 0 "$A/sudoers.hl-devin.avant" "$SUD.tmp"
    if valide hl-devin.tmp; then mv "$SUD.tmp" "$SUD"; else rm -f "$SUD.tmp"; chattr +i "$SUD"; echo "droits archivés invalides — rien n'est changé"; exit 1; fi
    chattr +i "$SUD"
    if [ -s "$A/deploiement-d155c5a.sh.retire" ] && [ ! -e "$OPS/deploiement-d155c5a.sh" ]; then install -m 500 -o 0 -g 0 "$A/deploiement-d155c5a.sh.retire" "$OPS/deploiement-d155c5a.sh"; chattr +i "$OPS/deploiement-d155c5a.sh"; fi
    if [ -e "$OPS/deploiement-etape3.sh" ]; then chattr -i "$OPS/deploiement-etape3.sh"; rm -f "$OPS/deploiement-etape3.sh"; fi
    if [ -s "$A/hl-monitor.sh.avant" ]; then install -m 700 -o 0 -g 0 "$A/hl-monitor.sh.avant" "$MON"; fi
    sync; umount $M; echo "ÉTAT D'ORIGINE REMIS"; exit 0
fi
constat() {
    echo "== C. constat sur les fichiers réellement installés"
    [ "$(sha256sum < "$OPS/deploiement-etape3.sh" | cut -d' ' -f1)" = "$H_DEP" ] || { echo "empreinte du script installé différente de celle attendue — arrêt"; exit 1; }
    [ "$(stat -c '%U:%G %a' "$OPS/deploiement-etape3.sh")" = "root:root 500" ] && lsattr "$OPS/deploiement-etape3.sh" | cut -d' ' -f1 | grep -q i || { echo "script mal protégé — arrêt"; exit 1; }
    [ ! -e "$OPS/deploiement-d155c5a.sh" ] || { echo "ancien script encore présent — arrêt"; exit 1; }
    if grep -q 'deploiement-d155c5a' "$SUD"; then echo "ancien script encore dans les droits — arrêt"; exit 1; fi
    [ "$(stat -c '%U:%G %a' "$SUD")" = "root:root 440" ] && lsattr "$SUD" | cut -d' ' -f1 | grep -q i || { echo "fichier de droits mal protégé — arrêt"; exit 1; }
    if [ $AVEC_MON = 1 ]; then [ "$(sha256sum < "$MON" | cut -d' ' -f1)" = "$H_MON" ] && [ "$(stat -c '%U:%G %a' "$MON")" = "root:root 700" ] || { echo "correctif de surveillance mal installé — arrêt"; exit 1; }; echo "correctif de surveillance installé (ancien fichier : hl-monitor.sh.bak)"; fi
    grep -v '^Defaults' "$SUD"
}

if [ "${1:-}" = VERIFIER ]; then
    # Lecture seule : constate l'installation avant tout redémarrage. Ne modifie rien.
    AVEC_MON=0; [ "$(sha256sum < "$MON" | cut -d' ' -f1)" = "$H_MON" ] && AVEC_MON=1
    constat
    ls -d $M/root/installation-etape3-*/termine >/dev/null 2>&1 || { echo "installation non terminée — arrêt"; exit 1; }
    sync; umount $M
    echo "VÉRIFICATION OK — le redémarrage reste une commande séparée, à saisir seulement après autorisation écrite"; exit 0
fi
AVEC_MON=0; [ "${1:-}" = SURVEILLANCE ] && AVEC_MON=1

echo "== A. vérifications (rien n'est encore modifié)"
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
curl -fsS -m 60 -o "$T/deploiement-etape3.sh" "$U/ops/deploiement-etape3.sh"
echo "$H_DEP  $T/deploiement-etape3.sh" | sha256sum -c -
bash -n "$T/deploiement-etape3.sh"
if [ $AVEC_MON = 1 ]; then
    curl -fsS -m 60 -o "$T/hl-monitor.sh" "$U/monitor/hl-monitor.sh"
    echo "$H_MON  $T/hl-monitor.sh" | sha256sum -c -
    bash -n "$T/hl-monitor.sh"; [ -f "$MON" ]
fi
printf "$DROITS" > $M/etc/sudoers.d/.hl-devin-essai; chown 0:0 $M/etc/sudoers.d/.hl-devin-essai; chmod 440 $M/etc/sudoers.d/.hl-devin-essai
if valide .hl-devin-essai; then rm -f $M/etc/sudoers.d/.hl-devin-essai; else rm -f $M/etc/sudoers.d/.hl-devin-essai; echo "NOUVEAUX DROITS INVALIDES — rien n'est modifié"; exit 1; fi

echo "== B. installation"
ARCH=$(ls -d $M/root/installation-etape3-*/ 2>/dev/null | while read -r d; do [ -f "$d/termine" ] || echo "${d%/}"; done | tail -1 || true)
if [ -n "$ARCH" ]; then echo "reprise : $ARCH"; else ARCH=$M/root/installation-etape3-$(date +%Y%m%d-%H%M%S); install -d -m 700 "$ARCH"; fi
[ -s "$ARCH/sudoers.hl-devin.avant" ] || cp -a "$SUD" "$ARCH/sudoers.hl-devin.avant"
chattr -i "$OPS/deploiement-etape3.sh" 2>/dev/null || true
install -m 500 -o 0 -g 0 "$T/deploiement-etape3.sh" "$OPS/deploiement-etape3.sh"; chattr +i "$OPS/deploiement-etape3.sh"
chattr -i "$SUD" 2>/dev/null || true
printf "$DROITS" > "$SUD.tmp"; chown 0:0 "$SUD.tmp"; chmod 440 "$SUD.tmp"
if valide hl-devin.tmp; then mv "$SUD.tmp" "$SUD"; else rm -f "$SUD.tmp"; chattr +i "$SUD"; echo "DROITS INVALIDES — droits d'origine conservés"; exit 1; fi
chattr +i "$SUD"
if [ -e "$OPS/deploiement-d155c5a.sh" ]; then
    chattr -i "$OPS/deploiement-d155c5a.sh"; install -m 000 -o 0 -g 0 "$OPS/deploiement-d155c5a.sh" "$ARCH/deploiement-d155c5a.sh.retire"
    [ "$(sha256sum < "$OPS/deploiement-d155c5a.sh")" = "$(sha256sum < "$ARCH/deploiement-d155c5a.sh.retire")" ] || { echo "archive incomplète — arrêt"; exit 1; }
    rm -f "$OPS/deploiement-d155c5a.sh"
fi
if [ $AVEC_MON = 1 ] && [ "$(sha256sum < "$MON" | cut -d' ' -f1)" != "$H_MON" ]; then
    [ -s "$ARCH/hl-monitor.sh.avant" ] || cp -a "$MON" "$ARCH/hl-monitor.sh.avant"; cp -a "$MON" "$MON.bak"
    install -m 700 -o 0 -g 0 "$T/hl-monitor.sh" "$MON"
fi

constat
touch "$ARCH/termine"; sync; umount $M
echo "INSTALLATION ÉTAPE 3 OK — archive : ${ARCH#$M} — aucun déploiement n'a été lancé, serveur non redémarré"
