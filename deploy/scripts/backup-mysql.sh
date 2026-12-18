#!/usr/bin/env bash
# Sauvegarde quotidienne : base MySQL + fichiers envoyés (icônes, avatars, pièces jointes privées), puis copie hors du serveur.
# Réglages dans /etc/testlinker-backup.env (droits 600) :
#   DB_NAME=testlinker  DB_USER=testlinker_backup  DB_PASSWORD=...
#   BACKUP_DIR=/var/backups/testlinker  KEEP_DAYS=14
#   RCLONE_REMOTE=hetzner-box:testlinker   (laisser vide pour ne garder qu'une copie locale, déconseillé)
set -euo pipefail

# shellcheck disable=SC1091
source /etc/testlinker-backup.env

BACKUP_DIR="${BACKUP_DIR:-/var/backups/testlinker}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date -u +%Y-%m-%dT%H%M%SZ)"
APP_STORAGE="${APP_STORAGE:-/var/www/testlinker/backend/storage/app}"

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

# Mot de passe passé par un fichier temporaire : jamais visible dans la liste des processus.
CNF="$(mktemp)"
trap 'rm -f "$CNF"' EXIT
printf '[client]\nuser=%s\npassword=%s\n' "$DB_USER" "$DB_PASSWORD" > "$CNF"

DB_FILE="$BACKUP_DIR/db-$STAMP.sql.gz"
mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --routines --triggers \
  --default-character-set=utf8mb4 "$DB_NAME" | gzip -9 > "$DB_FILE"

FILES_FILE="$BACKUP_DIR/files-$STAMP.tar.gz"
# public/ : icônes et avatars ; private/attachments/ : pièces jointes (lot 9), si elles sont sur le serveur.
FILES=(public)
[ -d "$APP_STORAGE/private/attachments" ] && FILES+=(private/attachments)
tar -czf "$FILES_FILE" -C "$APP_STORAGE" "${FILES[@]}"

# Contrôle : l'archive de la base doit être lisible et se terminer par « Dump completed ».
gzip -t "$DB_FILE"
zcat "$DB_FILE" | tail -n 1 | grep -q "Dump completed" || { echo "Sauvegarde incomplète : $DB_FILE"; exit 1; }

if [ -n "${RCLONE_REMOTE:-}" ]; then
  rclone copy "$DB_FILE" "$RCLONE_REMOTE/" --quiet
  rclone copy "$FILES_FILE" "$RCLONE_REMOTE/" --quiet
  rclone delete "$RCLONE_REMOTE/" --min-age "${KEEP_DAYS}d" --quiet || true
fi

find "$BACKUP_DIR" -type f -mtime +"$KEEP_DAYS" -delete
echo "$(date -u +%FT%TZ) sauvegarde OK : $(du -h "$DB_FILE" | cut -f1) base, $(du -h "$FILES_FILE" | cut -f1) fichiers"
