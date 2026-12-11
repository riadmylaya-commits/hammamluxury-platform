#!/usr/bin/env bash
# INSTALLATION DES SCRIPTS CORRIGÉS DE L'ÉTAPE 3 (mode de secours de l'hébergeur, disque du serveur monté dans /mnt).
# Remplace dans /opt/hl-ops deploiement-etape3.sh et retour-arriere-code.sh par leurs versions corrigées, ajoute secours-etape3.sh et son
# droit pour le compte hl-devin. Chaque fichier est téléchargé depuis un commit Git précis et son empreinte SHA-256 est vérifiée avant
# toute modification. Les fichiers remplacés sont archivés. Avec VERIFIER : relecture seule de ce qui est installé.
# N'exécute aucun déploiement, ne touche ni au site, ni à la base, ni à .env, et ne redémarre pas le serveur.
set -euo pipefail
M=/mnt; OPS=$M/opt/hl-ops; SUD=$M/etc/sudoers.d/hl-devin
U=https://raw.githubusercontent.com/riadmylaya-commits/hammamluxury-platform/54b42c2e5da245284357ff3c3b1f85cd3dd12c71/deploy/ops
declare -A H=( [deploiement-etape3.sh]=186309b064b2102007fb3a2339746015a787ce0d4e6b1d04bd5900bbfc37d871 [retour-arriere-code.sh]=ec580ef1ef3812b5f6bb20939d71ba8bf2a37fc6cede550a1b41fb0e48ae9082 [secours-etape3.sh]=d43ac59983c520f2578ada02897da21cbec2ce79ca5e7416df4d8c4adaec0ef6 )
DROITS='Defaults:hl-devin !requiretty, log_output\nhl-devin ALL=(root) NOPASSWD: /opt/hl-ops/diagnostic-root-minimal.sh, /opt/hl-ops/diagnostic-root-complet.sh, /opt/hl-ops/sommes-de-controle.sh, /opt/hl-ops/prep-sauvegarde.sh, /opt/hl-ops/prep-test-restauration.sh, /opt/hl-ops/recette.sh, /opt/hl-ops/deploiement-etape3.sh, /opt/hl-ops/retour-arriere-code.sh, /opt/hl-ops/secours-etape3.sh\n'
mountpoint -q $M || mount /dev/sda1 $M
grep -q '^hl-devin:' $M/etc/passwd; [ -d "$OPS" ]; [ -f "$SUD" ]
valide() { chroot $M /usr/sbin/visudo -cf "/etc/sudoers.d/$1"; }
protege() { local a; a=$(lsattr "$1" | cut -d' ' -f1); [[ "$a" == *i* ]]; }
constat() {
    local f
    for f in "${!H[@]}"; do
        [ "$(sha256sum < "$OPS/$f" | cut -d' ' -f1)" = "${H[$f]}" ] || { echo "$f : empreinte installée différente de celle attendue — arrêt"; exit 1; }
        [ "$(stat -c '%U:%G %a' "$OPS/$f")" = "root:root 500" ] && protege "$OPS/$f" || { echo "$f : mal protégé — arrêt"; exit 1; }
        echo "$f : empreinte conforme, root, exécution seule, non modifiable"
    done
    [ "$(stat -c '%U:%G %a' "$SUD")" = "root:root 440" ] && protege "$SUD" || { echo "fichier de droits mal protégé — arrêt"; exit 1; }
    [ "$(cat "$SUD")" = "$(printf "$DROITS")" ] || { echo "droits installés différents de ceux attendus — arrêt"; exit 1; }
    echo "droits du compte hl-devin : conformes (secours-etape3.sh ajouté)"
}
if [ "${1:-}" = VERIFIER ]; then constat; sync; umount $M; echo "VÉRIFICATION OK — le redémarrage reste une commande séparée"; exit 0; fi

echo "== A. vérifications (rien n'est encore modifié)"
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
for f in "${!H[@]}"; do
    curl -fsS -m 60 -o "$T/$f" "$U/$f"
    echo "${H[$f]}  $T/$f" | sha256sum -c -
    bash -n "$T/$f"
done
printf "$DROITS" > $M/etc/sudoers.d/.hl-devin-essai; chown 0:0 $M/etc/sudoers.d/.hl-devin-essai; chmod 440 $M/etc/sudoers.d/.hl-devin-essai
if valide .hl-devin-essai; then rm -f $M/etc/sudoers.d/.hl-devin-essai; else rm -f $M/etc/sudoers.d/.hl-devin-essai; echo "NOUVEAUX DROITS INVALIDES — rien n'est modifié"; exit 1; fi

echo "== B. installation"
ARCH=$M/root/installation-correctif-$(date +%Y%m%d-%H%M%S); install -d -m 700 "$ARCH"
cp -a "$SUD" "$ARCH/sudoers.hl-devin.avant"
for f in "${!H[@]}"; do
    if [ -e "$OPS/$f" ]; then cp -a "$OPS/$f" "$ARCH/$f.avant"; chattr -i "$OPS/$f" 2>/dev/null || true; fi
    install -m 500 -o 0 -g 0 "$T/$f" "$OPS/$f"; chattr +i "$OPS/$f"
done
chattr -i "$SUD" 2>/dev/null || true
printf "$DROITS" > "$SUD.tmp"; chown 0:0 "$SUD.tmp"; chmod 440 "$SUD.tmp"
if valide hl-devin.tmp; then mv "$SUD.tmp" "$SUD"; else rm -f "$SUD.tmp"; chattr +i "$SUD"; echo "DROITS INVALIDES — droits d'origine conservés"; exit 1; fi
chattr +i "$SUD"
echo "== C. constat sur les fichiers réellement installés"
constat
sync; umount $M
echo "INSTALLATION DU CORRECTIF OK — archive : ${ARCH#$M} — aucun déploiement n'a été lancé, serveur non redémarré"
