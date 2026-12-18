#!/usr/bin/env bash
# Essais de charge sur une copie locale isolée : base « hl_charge », serveur local 127.0.0.1:8097, e-mails jamais envoyés.
# Usage : bash docs/charge/essai-charge.sh [paliers...]   (par défaut : 6 20 50 100 300)
set -euo pipefail
cd "$(dirname "$0")/../.."
# Cache et sessions dans la base isolée : rien n'est partagé avec une autre installation, et rien n'est vidé ailleurs.
export APP_ENV=local DB_HOST=127.0.0.1 DB_DATABASE=hl_charge MAIL_MAILER=array QUEUE_CONNECTION=sync APP_DEBUG=false CACHE_STORE=database SESSION_DRIVER=database
# Une configuration mise en cache ignorerait les réglages ci-dessus (file d'attente, e-mails, base) : refus.
[ ! -e bootstrap/cache/config.php ] || { echo "Refusé : configuration en cache (bootstrap/cache/config.php). Lancer « php artisan config:clear » sur cette copie."; exit 1; }
PORT=8097; OUT=${HL_CHARGE_OUT:-storage/app/charge}; mkdir -p "$OUT"
[ "$(php artisan tinker --execute='echo DB::connection()->getDatabaseName();' 2>/dev/null | tail -1)" = hl_charge ] \
  || { echo "Refusé : la base active n'est pas hl_charge."; exit 1; }
php artisan migrate --force >/dev/null
php artisan db:seed --class=ReferenceSeeder --force >/dev/null
PHP_CLI_SERVER_WORKERS=${HL_CHARGE_WORKERS:-4} php -S 127.0.0.1:$PORT -t public >"$OUT/serveur.log" 2>&1 &
SRV=$!; trap 'kill $SRV 2>/dev/null' EXIT; sleep 2
for N in "${@:-6 20 50 100 300}"; do for n in $N; do
  php artisan hl:load-seed --spas="$n" | tail -1
  for u in 5 20; do python3 docs/charge/charge.py --spas="$n" --users=$u --seconds="${HL_CHARGE_SECONDS:-30}" | tee -a "$OUT/lecture.jsonl"; done
  # Écriture : 12 demandes simultanées sur le même créneau ; trois cabines existent, donc trois acceptées exactement.
  P=; D=$(date -d "+$((40 + RANDOM % 300)) days" +%F)" $((9 + RANDOM % 12)):00"; S=$(printf 'charge-%04d' "$n")
  for i in $(seq 12); do php artisan hl:book "$S" "$D" massage --party=1 --email="c$i@charge.test" & P="$P $!"; done >"$OUT/ecriture.txt" 2>&1; wait $P || true
  echo "{\"etablissements\":$n,\"demandes_simultanees\":12,\"places\":3,\"acceptees\":$(grep -c '"ok":true' "$OUT/ecriture.txt" || true),\"refusees\":$(grep -c '"ok":false' "$OUT/ecriture.txt" || true)}" | tee -a "$OUT/ecriture.jsonl"
done; done
