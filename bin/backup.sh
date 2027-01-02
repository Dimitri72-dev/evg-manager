#!/bin/sh
# Sauvegarde la base et les photos de production. Usage : bin/backup.sh
#   BACKUP_DIR        dossier de destination (backups)
#   BACKUP_KEEP_DAYS  duree de conservation, en jours (14)
#   BACKUP_KEEP_PHOTOS_DAYS  duree de conservation des photos, plus lourdes (3)
set -eu
umask 077
cd "$(dirname "$0")/.."

dir=${BACKUP_DIR:-backups}
mkdir -p "$dir"
file="$dir/evg-$(date +%Y%m%d-%H%M%S).dump"
photos="${file%.dump}.photos.tar"
trap 'rm -f "$file.tmp" "$photos.tmp"' EXIT

# Les sessions ouvertes et le cache n'ont pas a etre restaures.
docker compose exec -T postgres pg_dump -U evg -d evg --format=custom \
    --exclude-table-data=sessions --exclude-table-data=cache --exclude-table-data=cache_locks > "$file.tmp"
# Une archive illisible ne doit pas passer pour une sauvegarde, ni faire supprimer les anciennes.
docker compose exec -T postgres pg_restore --list < "$file.tmp" > /dev/null
# Apres la base : chaque photo connue de la sauvegarde y figure, sauf si elle vient d'etre supprimee.
docker compose exec -T app tar -C storage/app/private -cf - gallery > "$photos.tmp"
tar -tf "$photos.tmp" > /dev/null
mv "$photos.tmp" "$photos"
mv "$file.tmp" "$file"

find "$dir" -maxdepth 1 -name 'evg-*.dump' -mtime "+${BACKUP_KEEP_DAYS:-14}" -delete
find "$dir" -maxdepth 1 -name 'evg-*.photos.tar' -mtime "+${BACKUP_KEEP_PHOTOS_DAYS:-3}" -delete
echo "Sauvegarde : $file et $photos"
