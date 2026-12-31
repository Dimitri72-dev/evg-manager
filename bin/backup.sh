#!/bin/sh
# Sauvegarde la base de production. Usage : bin/backup.sh
#   BACKUP_DIR        dossier de destination (backups)
#   BACKUP_KEEP_DAYS  duree de conservation, en jours (14)
set -eu
umask 077
cd "$(dirname "$0")/.."

dir=${BACKUP_DIR:-backups}
mkdir -p "$dir"
file="$dir/evg-$(date +%Y%m%d-%H%M%S).dump"
trap 'rm -f "$file.tmp"' EXIT

# Les sessions ouvertes et le cache n'ont pas a etre restaures.
docker compose exec -T postgres pg_dump -U evg -d evg --format=custom \
    --exclude-table-data=sessions --exclude-table-data=cache --exclude-table-data=cache_locks > "$file.tmp"
# Une archive illisible ne doit pas passer pour une sauvegarde, ni faire supprimer les anciennes.
docker compose exec -T postgres pg_restore --list < "$file.tmp" > /dev/null
mv "$file.tmp" "$file"

find "$dir" -maxdepth 1 -name 'evg-*.dump' -mtime "+${BACKUP_KEEP_DAYS:-14}" -delete
echo "Sauvegarde : $file"
