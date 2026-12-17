#!/usr/bin/env bash
# N'ouvre les ports 80 et 443 qu'aux adresses de Cloudflare, et met TRUSTED_PROXIES à jour
# pour que Laravel voie l'IP réelle des visiteurs (limitation des tentatives de connexion).
# Le SSH reste ouvert à vos adresses : réglez ADMIN_IPS avant le premier lancement.
set -euo pipefail

ADMIN_IPS="${ADMIN_IPS:-}"   # ex. « 198.51.100.10 203.0.113.0/24 »
ENV_FILE="${ENV_FILE:-/var/www/testlinker/backend/.env}"

V4="$(curl -fsS https://www.cloudflare.com/ips-v4)"
V6="$(curl -fsS https://www.cloudflare.com/ips-v6)"
[ -n "$V4" ] && [ -n "$V6" ] || { echo "Liste Cloudflare vide : rien n'est modifié"; exit 1; }

if command -v ufw >/dev/null; then
  ufw --force reset >/dev/null
  ufw default deny incoming
  ufw default allow outgoing
  if [ -n "$ADMIN_IPS" ]; then
    for ip in $ADMIN_IPS; do ufw allow from "$ip" to any port 22 proto tcp; done
  else
    echo "ATTENTION : ADMIN_IPS vide, le SSH reste ouvert à tous (à corriger)."
    ufw allow 22/tcp
  fi
  for ip in $V4 $V6; do
    ufw allow from "$ip" to any port 80,443 proto tcp
  done
  ufw --force enable
fi

PROXIES="$(echo $V4 $V6 | tr ' ' ',')"
if [ -f "$ENV_FILE" ]; then
  if grep -q '^TRUSTED_PROXIES=' "$ENV_FILE"; then
    sed -i "s#^TRUSTED_PROXIES=.*#TRUSTED_PROXIES=${PROXIES}#" "$ENV_FILE"
  else
    echo "TRUSTED_PROXIES=${PROXIES}" >> "$ENV_FILE"
  fi
  (cd "$(dirname "$ENV_FILE")" && sudo -u www-data php artisan config:cache >/dev/null)
fi
echo "$(date -u +%FT%TZ) Cloudflare : $(echo $V4 $V6 | wc -w) plages autorisées"
