#!/usr/bin/env bash
# SECOURS DE L'ÉTAPE 3 (production, root) — commande INDÉPENDANTE du déploiement et du retour arrière : elle ne partage avec eux que le
# verrou « une seule intervention à la fois ». À utiliser si l'un des deux s'est arrêté en laissant le site en maintenance.
#   secours-etape3.sh ETAT               → lecture seule : version, maintenance, file d'envoi, services, migrations, fiches, pages.
#   secours-etape3.sh SERVICES           → relance uniquement les services arrêtés (web, base, Redis, PHP, tâches, supervisor, fail2ban).
#                                           Ne rouvre pas le site et ne relance pas la file d'envoi.
#   secours-etape3.sh SORTIR CONFIRMER   → sort du mode maintenance et relance la file d'envoi, SEULEMENT si le code installé est entier :
#                                           soit l'ancienne version 1afc6f6, soit la version validée (empreinte ci-dessous) avec toutes ses
#                                           migrations. Refuse si une fiche n'est pas en brouillon, si la facturation est activée, si une
#                                           facture ou un paiement existe, ou si un déploiement attend la confirmation de l'e-mail de contrôle
#                                           (dans ce cas : deploiement-etape3.sh ROUVRIR, ou retour-arriere-code.sh).
#                                           Si une page ne répond pas 200 après la réouverture, le site est remis en maintenance.
# Ne modifie ni le code, ni la base, ni .env ; ne publie rien ; n'active ni facturation ni paiement ; ne redémarre pas le serveur.
# Volontairement sans « set -e » ni « pipefail » : chaque contrôle est explicite et son échec est annoncé en clair.
set -u
TREE=1e9a27d1b1911c520de684b7313a88e0b51a0fc0
FROM=1afc6f6bfe99e0940ee5fe4352b2d4cef7c86fcc
APP=/var/www/hammamluxury; DB=hl_platform; SITE=https://prod.hammamluxury.com; ATTENTE=/root/deploiement-en-attente
SERVICES="nginx mariadb redis-server php8.3-fpm cron supervisor fail2ban"
MODE="${1:-}"
case "$MODE" in ETAT|SERVICES) ;; SORTIR) [ "${2:-}" = CONFIRMER ] || { echo "ajouter CONFIRMER"; exit 2; } ;; *) echo "usage : secours-etape3.sh ETAT | SERVICES | SORTIR CONFIRMER"; exit 2 ;; esac
exec 9>/run/lock/hl-intervention.lock
if ! flock -n 9; then echo "une autre intervention est en cours (déploiement ou retour arrière) — arrêt, rien n'est modifié"; exit 1; fi
exec > >(tee -a "/root/secours-$(date +%Y%m%d-%H%M%S).log") 2>&1
install -d -o deploy -g deploy -m 700 /tmp/deploy-home
q() { mariadb -N -B "$DB" -e "$1" 2>&1; }
g() { sudo -u deploy -H git -C "$APP" "$@" 2>&1; }
art() { sudo -u deploy -H env HOME=/tmp/deploy-home php "$APP/artisan" "$@" 2>&1; }
url() { local c; c=$(curl -s -o /dev/null -w '%{http_code}' -m 20 "$SITE$1" 2>/dev/null); echo "${c:-000}"; }
file() { local s; s=$(supervisorctl status hl-queue 2>&1); echo "$s" | head -1; }

etat() {
    HEAD=$(g rev-parse HEAD); ARBRE=$(g rev-parse 'HEAD^{tree}'); SALE=$(g status --porcelain --untracked-files=no)
    case "$HEAD" in "$FROM") VERSION="ancienne version 1afc6f6" ;; *) if [ "$ARBRE" = "$TREE" ]; then VERSION="version validée (empreinte conforme)"; else VERSION="INCONNUE"; fi ;; esac
    MS=$(art migrate:status); ENATT=$(echo "$MS" | grep -c Pending); NBMIG=$(q 'SELECT COUNT(*) FROM migrations')
    NONBROUILLON=$(q "SELECT COUNT(*) FROM spas WHERE status<>'draft'"); NBFICHES=$(q 'SELECT COUNT(*) FROM spas'); NBRES=$(q 'SELECT COUNT(*) FROM bookings')
    ARGENT=$(q "SELECT (SELECT COUNT(*) FROM invoices)+(SELECT COUNT(*) FROM invoice_payments)+(SELECT COUNT(*) FROM billing_settings WHERE \`key\`='enabled' AND value IN ('1','true'))")
    ENVFACT=0; grep -Eq '^HL_BILLING_ENABLED=("?)(true|1)' "$APP/.env" && ENVFACT=1
    MAINT=non; [ -f "$APP/storage/framework/down" ] && MAINT=oui
    echo "code : $HEAD — $VERSION ; fichiers suivis modifiés : $([ -z "$SALE" ] && echo aucun || echo OUI)"
    echo "migrations : $NBMIG appliquées, $ENATT en attente"
    echo "fiches : $NBFICHES, dont non brouillon : $NONBROUILLON ; réservations : $NBRES ; factures + paiements + facturation activée : $ARGENT ; facturation dans .env : $ENVFACT"
    echo "maintenance : $MAINT ; déploiement en attente de l'e-mail de contrôle : $([ -e "$ATTENTE" ] && echo oui || echo non)"
    echo "file d'envoi : $(file)"
    for s in $SERVICES; do echo "service $s : $(systemctl is-active "$s" 2>&1)"; done
    for u in /up /fr /en /admin/login; do echo "$u → $(url "$u")"; done
}

echo "== secours $MODE — $(date -Is)"
if [ "$MODE" = ETAT ]; then etat; exit 0; fi

if [ "$MODE" = SERVICES ]; then
    RC=0
    for s in $SERVICES; do
        if [ "$(systemctl is-active "$s" 2>&1)" = active ]; then echo "service $s : actif, non touché"
        else systemctl start "$s" 2>&1; sleep 2; r=$(systemctl is-active "$s" 2>&1); echo "service $s : relancé → $r"; [ "$r" = active ] || RC=1; fi
    done
    echo "file d'envoi (non relancée par cette commande) : $(file)"
    [ $RC = 0 ] && echo "SERVICES OK" || echo "UN SERVICE NE DÉMARRE PAS — voir ci-dessus"
    exit $RC
fi

# SORTIR CONFIRMER
etat
refus() { echo "REFUS — $1. Rien n'est modifié."; exit 1; }
[ "$MAINT" = oui ] || refus "le site n'est pas en maintenance"
[ ! -e "$ATTENTE" ] || refus "un déploiement attend la confirmation de l'e-mail de contrôle : utiliser deploiement-etape3.sh ROUVRIR ou retour-arriere-code.sh"
[ -z "$SALE" ] || refus "des fichiers suivis du code sont modifiés"
[ "$VERSION" != INCONNUE ] || refus "le code installé n'est ni l'ancienne version ni la version validée"
[ "$ENATT" = 0 ] || refus "$ENATT migration(s) en attente : le code et la base ne correspondent pas"
[ "$NONBROUILLON" = 0 ] || refus "une fiche n'est pas en brouillon"
[ "$ARGENT" = 0 ] && [ "$ENVFACT" = 0 ] || refus "facture, paiement ou facturation activée"
for s in nginx mariadb redis-server php8.3-fpm supervisor; do [ "$(systemctl is-active "$s" 2>&1)" = active ] || refus "le service $s est arrêté (lancer d'abord : secours-etape3.sh SERVICES)"; done
[ "$(url /up)" = 200 ] || refus "le contrôle de santé /up ne répond pas 200"

supervisorctl start hl-queue >/dev/null 2>&1
case "$(file)" in *RUNNING*) echo "file d'envoi : en marche" ;; *) refus "la file d'envoi ne démarre pas ($(file))" ;; esac
art up
OK=1; for u in /fr /en /fr/recherche /admin/login /partenaire/login /up; do c=$(url "$u"); echo "$u → $c"; [ "$c" = 200 ] || OK=0; done
ENT=$(curl -sI -m 20 "$SITE/fr" 2>/dev/null); if echo "$ENT" | grep -qi '^x-robots-tag:.*noindex'; then echo "site non indexable"; else echo "en-tête noindex absent"; OK=0; fi
if [ $OK = 1 ]; then echo "SORTIE DE MAINTENANCE OK — $VERSION, file d'envoi en marche"; exit 0; fi
art down --retry=60; supervisorctl stop hl-queue >/dev/null 2>&1
echo "ÉCHEC — une page ne répond pas correctement : site remis en maintenance, file d'envoi arrêtée"; exit 1
