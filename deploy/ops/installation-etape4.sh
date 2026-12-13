#!/usr/bin/env bash
# INSTALLATION DES SCRIPTS DE L'ÉTAPE 4 (mode de secours de l'hébergeur, disque du serveur monté dans /mnt).
# Dépose deploiement-etape4.sh et secours-etape4.sh dans /opt/hl-ops (root, exécution seule, non modifiables), retire ceux de l'étape 3
# (archivés), met à jour les droits du compte hl-devin et corrige la rotation du journal de surveillance (/etc/logrotate.d/hl-monitor).
# Chaque fichier est téléchargé depuis un commit Git précis et son empreinte SHA-256 est vérifiée avant toute modification.
# retour-arriere-code.sh déjà installé est conservé tel quel (son empreinte est contrôlée).
# VERIFIER : relecture seule. ANNULER <dossier d'archive> : remet l'état d'origine. Relançable.
# N'exécute aucun déploiement, ne touche ni au site, ni à la base, ni à .env, et ne redémarre pas le serveur.
set -euo pipefail
M=/mnt; OPS=$M/opt/hl-ops; SUD=$M/etc/sudoers.d/hl-devin; LR=$M/etc/logrotate.d/hl-monitor
U=https://raw.githubusercontent.com/riadmylaya-commits/hammamluxury-platform/0d67025ae83a3810c5e47b5547d0d1271eab41d5/deploy/ops
declare -A H=( [deploiement-etape4.sh]=6d3fab4534796751964c2f4b2c671a21be07bebd296ac31c97d607a1e75a6958 [secours-etape4.sh]=9976bc74e8b3385ff291839c7369555117caf77097410b39b48233bd50ff616f )
H_RETOUR=ec580ef1ef3812b5f6bb20939d71ba8bf2a37fc6cede550a1b41fb0e48ae9082
ANCIENS="deploiement-etape3.sh secours-etape3.sh"
DROITS='Defaults:hl-devin !requiretty, log_output\nhl-devin ALL=(root) NOPASSWD: /opt/hl-ops/diagnostic-root-minimal.sh, /opt/hl-ops/diagnostic-root-complet.sh, /opt/hl-ops/sommes-de-controle.sh, /opt/hl-ops/prep-sauvegarde.sh, /opt/hl-ops/prep-test-restauration.sh, /opt/hl-ops/recette.sh, /opt/hl-ops/deploiement-etape4.sh, /opt/hl-ops/retour-arriere-code.sh, /opt/hl-ops/secours-etape4.sh\n'
ROTATION='/var/log/hl-monitor.log /var/log/hl-backup.log {\n    su root root\n    weekly\n    rotate 8\n    compress\n    missingok\n    notifempty\n}\n'
mountpoint -q $M || mount /dev/sda1 $M
grep -q '^hl-devin:' $M/etc/passwd; [ -d "$OPS" ]; [ -f "$SUD" ]
valide() { chroot $M /usr/sbin/visudo -cf "/etc/sudoers.d/$1"; }
protege() { local a; a=$(lsattr "$1" | cut -d' ' -f1); [[ "$a" == *i* ]]; }
pose_droits() { # $1 = fichier source ; remplace les droits seulement s'ils sont valides
    chattr -i "$SUD" 2>/dev/null || true; install -m 440 -o 0 -g 0 "$1" "$SUD.tmp"
    if valide hl-devin.tmp; then mv "$SUD.tmp" "$SUD"; chattr +i "$SUD"; else rm -f "$SUD.tmp"; chattr +i "$SUD"; echo "DROITS INVALIDES — droits en place conservés"; exit 1; fi
}
constat() {
    local f
    for f in "${!H[@]}"; do
        [ "$(sha256sum < "$OPS/$f" | cut -d' ' -f1)" = "${H[$f]}" ] || { echo "$f : empreinte installée différente de celle attendue — arrêt"; exit 1; }
        [ "$(stat -c '%U:%G %a' "$OPS/$f")" = "root:root 500" ] && protege "$OPS/$f" || { echo "$f : mal protégé — arrêt"; exit 1; }
        echo "$f : empreinte conforme, root, exécution seule, non modifiable"
    done
    [ "$(sha256sum < "$OPS/retour-arriere-code.sh" | cut -d' ' -f1)" = "$H_RETOUR" ] && protege "$OPS/retour-arriere-code.sh" || { echo "retour-arriere-code.sh : empreinte ou protection inattendue — arrêt"; exit 1; }
    echo "retour-arriere-code.sh : inchangé, empreinte conforme"
    for f in $ANCIENS; do [ ! -e "$OPS/$f" ] || { echo "$f encore présent — arrêt"; exit 1; }; done
    [ "$(stat -c '%U:%G %a' "$SUD")" = "root:root 440" ] && protege "$SUD" || { echo "fichier de droits mal protégé — arrêt"; exit 1; }
    [ "$(cat "$SUD")" = "$(printf "$DROITS")" ] || { echo "droits installés différents de ceux attendus — arrêt"; exit 1; }
    [ "$(cat "$LR")" = "$(printf "$ROTATION")" ] || { echo "rotation du journal de surveillance non corrigée — arrêt"; exit 1; }
    echo "droits du compte hl-devin et rotation du journal de surveillance : conformes"
}
if [ "${1:-}" = VERIFIER ]; then
    constat; ls -d $M/root/installation-etape4-*/termine >/dev/null 2>&1 || { echo "installation non terminée — arrêt"; exit 1; }
    sync; umount $M; echo "VÉRIFICATION OK — le redémarrage reste une commande séparée"; exit 0
fi
if [ "${1:-}" = ANNULER ]; then
    A="${2:-}"; [[ "$A" =~ ^$M/root/installation-etape4-[0-9]{8}-[0-9]{6}$ ]] && [ -s "$A/sudoers.hl-devin.avant" ] || { echo "dossier d'archive invalide"; exit 2; }
    pose_droits "$A/sudoers.hl-devin.avant"
    for f in $ANCIENS; do if [ -s "$A/$f.retire" ] && [ ! -e "$OPS/$f" ]; then install -m 500 -o 0 -g 0 "$A/$f.retire" "$OPS/$f"; chattr +i "$OPS/$f"; fi; done
    for f in "${!H[@]}"; do if [ -e "$OPS/$f" ]; then chattr -i "$OPS/$f"; rm -f "$OPS/$f"; fi; done
    if [ -e "$A/logrotate.hl-monitor.avant" ]; then install -m 644 -o 0 -g 0 "$A/logrotate.hl-monitor.avant" "$LR"; fi
    sync; umount $M; echo "ÉTAT D'ORIGINE REMIS"; exit 0
fi

echo "== A. vérifications (rien n'est encore modifié)"
[ "$(sha256sum < "$OPS/retour-arriere-code.sh" | cut -d' ' -f1)" = "$H_RETOUR" ] || { echo "retour-arriere-code.sh installé inattendu — arrêt"; exit 1; }
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
for f in "${!H[@]}"; do
    curl -fsS -m 60 -o "$T/$f" "$U/$f"
    echo "${H[$f]}  $T/$f" | sha256sum -c -
    bash -n "$T/$f"
done
printf "$DROITS" > "$T/droits"
install -m 440 -o 0 -g 0 "$T/droits" $M/etc/sudoers.d/.hl-devin-essai
if valide .hl-devin-essai; then rm -f $M/etc/sudoers.d/.hl-devin-essai; else rm -f $M/etc/sudoers.d/.hl-devin-essai; echo "NOUVEAUX DROITS INVALIDES — rien n'est modifié"; exit 1; fi

echo "== B. installation"
ARCH=$(ls -d $M/root/installation-etape4-*/ 2>/dev/null | while read -r d; do [ -f "$d/termine" ] || echo "${d%/}"; done | tail -1 || true)
if [ -n "$ARCH" ]; then echo "reprise : $ARCH"; else ARCH=$M/root/installation-etape4-$(date +%Y%m%d-%H%M%S); install -d -m 700 "$ARCH"; fi
[ -s "$ARCH/sudoers.hl-devin.avant" ] || cp -a "$SUD" "$ARCH/sudoers.hl-devin.avant"
for f in "${!H[@]}"; do
    chattr -i "$OPS/$f" 2>/dev/null || true
    install -m 500 -o 0 -g 0 "$T/$f" "$OPS/$f"; chattr +i "$OPS/$f"
done
pose_droits "$T/droits"
for f in $ANCIENS; do
    if [ -e "$OPS/$f" ]; then
        chattr -i "$OPS/$f"; install -m 000 -o 0 -g 0 "$OPS/$f" "$ARCH/$f.retire"
        [ "$(sha256sum < "$OPS/$f")" = "$(sha256sum < "$ARCH/$f.retire")" ] || { echo "archive incomplète — arrêt"; exit 1; }
        rm -f "$OPS/$f"
    fi
done
if [ "$(cat "$LR" 2>/dev/null)" != "$(printf "$ROTATION")" ]; then
    if [ -e "$LR" ] && [ ! -e "$ARCH/logrotate.hl-monitor.avant" ]; then cp -a "$LR" "$ARCH/logrotate.hl-monitor.avant"; fi
    printf "$ROTATION" > "$T/rotation"; install -m 644 -o 0 -g 0 "$T/rotation" "$LR"
fi
echo "== C. constat sur les fichiers réellement installés"
constat
touch "$ARCH/termine"; sync; umount $M
echo "INSTALLATION ÉTAPE 4 OK — archive : ${ARCH#$M} — aucun déploiement n'a été lancé, serveur non redémarré"
