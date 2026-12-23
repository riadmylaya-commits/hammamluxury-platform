#!/usr/bin/env bash
# Surveillance HammamLuxury (cron toutes les 15 min). Alerte e-mail via hl-alert.sh (PR sauvegardes) en cas d'anomalie,
# une seule fois par anomalie (état dans /var/lib/hl-monitor), puis message de retour à la normale.
# Usage : hl-monitor.sh [baseline]   — « baseline » (ré)enregistre les empreintes des fichiers critiques.
set -uo pipefail
APP="${HL_APP_DIR:-/var/www/hammamluxury}"
URL="${HL_PUBLIC_URL:-https://staging.hammamluxury.com}"
STATE=/var/lib/hl-monitor; mkdir -p "$STATE"
LOG=/var/log/hl-monitor.log
DISK_MAX="${HL_DISK_MAX_PCT:-85}"; CERT_MIN_DAYS="${HL_CERT_MIN_DAYS:-14}"
LOGIN_MAX="${HL_LOGIN_FAIL_MAX:-30}"      # tentatives de connexion refusées (429/422) en 15 min, toutes IP confondues
ERR_MAX="${HL_APP_ERR_MAX:-5}"            # lignes ERROR/CRITICAL Laravel en 15 min

# Fichiers dont toute modification doit être signalée (code déployé exclu : il change à chaque release).
INTEGRITY=( "$APP/.env" "$APP/public/index.php" "$APP/public/.htaccess" /etc/nginx/nginx.conf /etc/nginx/sites-available/hammamluxury
  /etc/ssh/sshd_config /etc/fail2ban/jail.d /etc/cron.d /etc/hl-backup/env /usr/local/sbin /etc/sudoers /etc/sudoers.d /root/.ssh/authorized_keys /home/deploy/.ssh/authorized_keys )

fingerprint() { for f in "${INTEGRITY[@]}"; do [ -e "$f" ] && find "$f" -type f -exec sha256sum {} + 2>/dev/null; done | sort -k2; }

if [ "${1:-}" = baseline ]; then fingerprint > "$STATE/integrity.baseline"; echo "Empreintes enregistrées : $(wc -l < "$STATE/integrity.baseline") fichiers"; exit 0; fi

ts() { date -Is; }
log() { echo "$(ts) $*" >> "$LOG"; }
alert() { # alert <clé> <sujet> <corps>  — n'envoie qu'au premier déclenchement
  local key="$1" subject="$2" body="$3"
  if [ ! -f "$STATE/active.$key" ]; then
    : > "$STATE/active.$key"; log "ALERTE[$key] $subject"
    [ -x /usr/local/sbin/hl-alert.sh ] && /usr/local/sbin/hl-alert.sh "Surveillance : $subject" "$body" >/dev/null 2>&1 || logger -t hl-monitor "ALERTE $subject"
  fi
}
resolve() { local key="$1"; if [ -f "$STATE/active.$key" ]; then rm -f "$STATE/active.$key"; log "RÉTABLI[$key]"
  [ -x /usr/local/sbin/hl-alert.sh ] && /usr/local/sbin/hl-alert.sh "Surveillance : retour à la normale ($key)" "L'anomalie « $key » n'est plus détectée." >/dev/null 2>&1; fi; }
check() { # check <clé> <condition_ok:0|1> <sujet> <corps>
  if [ "$2" -eq 0 ]; then resolve "$1"; else alert "$1" "$3" "$4"; fi
}

# 1. Services
down=(); for s in nginx php8.3-fpm mariadb redis-server supervisor fail2ban cron; do systemctl is-active --quiet "$s" || down+=("$s"); done
# hl-queue se relance seul toutes les heures (--max-time) : un état transitoire (STARTING) n'est pas une panne. Second contrôle après 20 s avant d'alerter.
queue_ok() { supervisorctl status hl-queue 2>/dev/null | grep -q RUNNING; }
queue_ok || { sleep 20; queue_ok; } || down+=("hl-queue")
check services $([ ${#down[@]} -eq 0 ] && echo 0 || echo 1) "service(s) arrêté(s) : ${down[*]:-}" "Services non actifs : ${down[*]:-}"

# 2. Site et base joignables
# Maintenance volontaire (« artisan down ») : le 503 et l'arrêt des tâches programmées sont attendus. Ils sont signalés une seule fois
# sous la clé « maintenance », jamais sous les clés « http » ou « scheduler » : un vrai incident garde ainsi sa propre alerte.
# Tous les autres contrôles restent actifs pendant la maintenance.
MAINT_MAX="${HL_MAINT_MAX_MIN:-180}"      # au-delà, la maintenance elle-même devient une anomalie
maint=0; [ -f "$APP/storage/framework/down" ] && maint=1
if [ $maint = 1 ]; then
  [ -f "$STATE/maint.start" ] || date +%s > "$STATE/maint.start"; rm -f "$STATE/maint.end"
  mmin=$(( ( $(date +%s) - $(cat "$STATE/maint.start") ) / 60 ))
  alert maintenance "site en maintenance" "Mode maintenance actif : réponse 503 et tâches programmées suspendues, attendu pendant un déploiement. Les autres contrôles restent actifs."
  check maintenance_long $([ "$mmin" -le "$MAINT_MAX" ] && echo 0 || echo 1) "maintenance active depuis $mmin min" "Le mode maintenance dure depuis plus de ${MAINT_MAX} min."
else
  if [ -f "$STATE/maint.start" ]; then rm -f "$STATE/maint.start"; date +%s > "$STATE/maint.end"; fi
  resolve maintenance; resolve maintenance_long
fi
code=$(curl -s -o /dev/null -m 15 -w '%{http_code}' "$URL/up" || echo 000)
check http $({ [ "$code" = 200 ] || { [ $maint = 1 ] && [ "$code" = 503 ]; }; } && echo 0 || echo 1) "site injoignable (HTTP $code)" "$URL/up a répondu $code."
mariadb -N -e "SELECT 1" >/dev/null 2>&1; check db $? "base MariaDB injoignable" "SELECT 1 a échoué."

# 3. Disque
use=$(df --output=pcent / | tail -1 | tr -dc 0-9)
check disk $([ "$use" -lt "$DISK_MAX" ] && echo 0 || echo 1) "disque à ${use} %" "Partition / remplie à ${use} % (seuil ${DISK_MAX} %)."

# 4. Certificat TLS
exp=$(echo | openssl s_client -servername "${URL#https://}" -connect "${URL#https://}:443" 2>/dev/null | openssl x509 -noout -enddate 2>/dev/null | cut -d= -f2)
days=$(( ( $(date -d "${exp:-now}" +%s) - $(date +%s) ) / 86400 ))
check cert $([ "$days" -ge "$CERT_MIN_DAYS" ] && echo 0 || echo 1) "certificat TLS expire dans $days j" "Expiration : ${exp:-inconnue}."

# 5. Intégrité des fichiers critiques
if [ -f "$STATE/integrity.baseline" ]; then
  diff=$(diff <(cat "$STATE/integrity.baseline") <(fingerprint) | grep '^[<>]' | awk '{print $1" "$3}' | sort -u | head -40)
  check integrity $([ -z "$diff" ] && echo 0 || echo 1) "fichier(s) critique(s) modifié(s)" "Différences (< baseline, > actuel) :"$'\n'"$diff"$'\n\n'"Si légitime : hl-monitor.sh baseline"
fi

# 6. Connexions refusées et erreurs applicatives (15 dernières minutes)
since=$(date -d '-15 min' '+%d/%b/%Y:%H:%M')
fails=$(awk -v s="$since" '{ t=substr($4,2,17); if (t>=s && $6=="\"POST" && $7 ~ /(login|two-factor|2fa|mot-de-passe)/ && ($9==429 || $9==422)) n++ } END{print n+0}' /var/log/nginx/access.log 2>/dev/null)
check logins $([ "${fails:-0}" -lt "$LOGIN_MAX" ] && echo 0 || echo 1) "$fails connexions refusées en 15 min" "Possible attaque par force brute : $fails réponses 429/422 sur les pages de connexion."
errs=$(find "$APP/storage/logs" -name 'laravel*.log' -mmin -15 -exec grep -hE "^\[[^]]+\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY)" {} + 2>/dev/null | awk -v s="$(date -u -d '-15 min' '+%Y-%m-%d %H:%M')" '{ if (substr($1,2,16) >= s) n++ } END{print n+0}')
check apperrors $([ "${errs:-0}" -lt "$ERR_MAX" ] && echo 0 || echo 1) "$errs erreurs applicatives en 15 min" "Voir $APP/storage/logs/laravel-$(date +%F).log"

# 6 ter. Droits d'écriture : un fichier créé par un autre compte (root, www-data) dans les journaux ou les caches empêche l'application
# d'écrire son journal ; ses erreurs deviennent alors invisibles du contrôle 6. Les fichiers publiés (photographies) ne sont pas concernés.
nowrite=$(sudo -u deploy find "$APP/storage/logs" "$APP/storage/framework" "$APP/bootstrap/cache" ! -type l ! -writable 2>&1 | head -20)
check writable $([ -z "$nowrite" ] && echo 0 || echo 1) "fichier(s) non inscriptible(s) par l'application" "Le compte deploy ne peut pas écrire :"$'\n'"$nowrite"$'\n\n'"Lancer les commandes artisan avec « sudo -u deploy -H », puis : chown deploy:deploy <fichier>."

# 6 bis. Application : tâche d'expiration, demandes en retard, file d'envoi, notifications, facturation / commissions / paiement.
# hl:monitor-state (lecture seule) fournit les indicateurs ; chaque incident n'est signalé qu'une fois, puis son retour à la normale.
SCHED_MAX="${HL_SCHED_MAX_SEC:-300}"      # la tâche d'expiration passe chaque minute : au-delà de 5 min elle est bloquée
QUEUE_MAX="${HL_QUEUE_MAX:-50}"           # envois en file d'attente
BILLING_EXPECTED="${HL_BILLING_EXPECTED:-0}"  # 0 : facturation, commissions et paiement en ligne doivent rester désactivés
state=$(sudo -u deploy -H php "$APP/artisan" hl:monitor-state 2>/dev/null)
st() { echo "$state" | awk -F= -v k="$1" '$1==k{print $2}'; }
if [ -z "$(st scheduler_age_sec)" ]; then
  check appstate 1 "indicateurs de l'application illisibles" "php artisan hl:monitor-state n'a rien renvoyé."
else
  resolve appstate
  age=$(st scheduler_age_sec)
  # Pendant la maintenance et dans les minutes qui suivent sa fin, l'ancienneté de la tâche n'est pas jugée (ni alerte, ni retour à la normale).
  grace=0; [ -f "$STATE/maint.end" ] && [ $(( $(date +%s) - $(cat "$STATE/maint.end") )) -le "$SCHED_MAX" ] && grace=1
  [ $maint = 1 ] || [ $grace = 1 ] || check scheduler $([ "$age" -ge 0 ] && [ "$age" -le "$SCHED_MAX" ] && echo 0 || echo 1) "tâche programmée bloquée" "La tâche d'expiration des demandes (chaque minute) n'a pas abouti depuis ${age} s (seuil ${SCHED_MAX} s ; -1 : jamais). Vérifier cron, « php artisan schedule:list » et les verrous."
  n=$(st waiting_overdue)
  check overdue $([ "$n" -eq 0 ] && echo 0 || echo 1) "$n demande(s) en attente après leur échéance" "Des demandes restent « en attente » plus de 5 min après leur heure limite : l'expiration automatique ne fonctionne pas."
  n=$(st queue_size)
  check queuelen $([ "$n" -le "$QUEUE_MAX" ] && echo 0 || echo 1) "file d'attente anormalement longue ($n)" "$n envois en attente (seuil ${QUEUE_MAX}). Vérifier hl-queue."
  # Trois états distincts : un envoi retenu par le plafond ne masque ni un envoi bloqué ni un échec.
  n=$(st notifications_stuck); n=${n:-0}
  check unsent $([ "$n" -eq 0 ] && echo 0 || echo 1) "$n notification(s) bloquée(s) en file" "Notifications restées en file plus de 15 min sans être retenues par le plafond d'envoi. Vérifier hl-queue et booking_notifications (status planned / queued)."
  n=$(st notifications_failed); n=${n:-0}
  check mailfailed $([ "$n" -eq 0 ] && echo 0 || echo 1) "$n notification(s) en échec d'envoi" "Envois refusés ou en erreur, non encore signalés. Voir « E-mails non distribués » et booking_notifications (status failed)."
  n=$(st notifications_held); n=${n:-0}
  check mailheld $([ "$n" -eq 0 ] && echo 0 || echo 1) "$n e-mail(s) retenu(s) par le plafond d'envoi" "Information : la réserve du plafond d'envoi est entamée ; ces e-mails non prioritaires attendent et repartiront seuls. Ce n'est pas un échec."
  if [ "$BILLING_EXPECTED" = 0 ]; then
    check billing $([ "$(st billing_enabled)" = 0 ] && echo 0 || echo 1) "facturation ACTIVÉE alors qu'elle doit rester désactivée" "billing_settings.enabled = 1. Aucune activation n'est autorisée sans accord écrit."
    c=$(st commission_bookings_24h); f=$(st commission_on_fees)
    check commissions $([ "$c" -eq 0 ] && [ "$f" = 0 ] && echo 0 || echo 1) "commissions actives ($c demande(s) en 24 h, frais : $f)" "Des demandes récentes portent une commission non nulle, ou la commission sur frais d'annulation est activée."
    pay=$(grep -ciE '^(STRIPE|PAYPAL|CMI|PAYZONE|PAYMENT|CHECKOUT|HL_ONLINE_PAYMENT)[A-Z_]*=.+' "$APP/.env" 2>/dev/null)
    check payments $([ "${pay:-0}" -eq 0 ] && echo 0 || echo 1) "paiement en ligne : $pay réglage(s) présent(s)" "Le fichier .env contient des réglages de prestataire de paiement. HammamLuxury n'encaisse aucun paiement."
  fi
fi

# 7. Redémarrage requis (mises à jour noyau) — information, une fois
[ -f /var/run/reboot-required ] && check reboot 1 "redémarrage requis (mise à jour noyau)" "Appliqué automatiquement à 04:30 UTC." || resolve reboot

# 8. Bannissements fail2ban (information dans le log uniquement)
log "ok services=${#down[@]} http=$code disk=${use}% cert=${days}j logins15=$fails errs15=$errs sched=${age:-?}s retard=$(st waiting_overdue) file=$(st queue_size) notif=$(st notifications_stuck)/$(st notifications_failed)/$(st notifications_held) fact=$(st billing_enabled) f2b=$(fail2ban-client status sshd 2>/dev/null | grep -oP 'Currently banned:\s*\K\d+')"
