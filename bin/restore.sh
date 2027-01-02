#!/bin/sh
# Remplace la base de production par une sauvegarde, et remet ses photos. Usage : bin/restore.sh <fichier.dump>
set -eu

[ $# -eq 1 ] && [ -r "$1" ] || { echo "Usage : $0 <fichier.dump>" >&2; exit 2; }
file=$(realpath "$1")
photos="${file%.dump}.photos.tar"
# Une archive abimee est refusee avant toute modification.
[ ! -e "$photos" ] || tar -tf "$photos" > /dev/null
cd "$(dirname "$0")/.."

printf 'Toutes les donnees actuelles seront remplacees par %s.\nTapez "restaurer" pour continuer : ' "$file"
read -r answer
[ "$answer" = restaurer ] || { echo "Abandon." >&2; exit 1; }

# Execute une commande SQL hors de la base de l'application.
sql() {
    docker compose exec -T postgres psql -q -v ON_ERROR_STOP=1 -U evg -d postgres -c "$1"
}

docker compose up -d --wait postgres
# Chargee a part : si l'archive est mauvaise, la base actuelle n'est pas touchee.
sql 'DROP DATABASE IF EXISTS evg_restore'
sql 'CREATE DATABASE evg_restore'
docker compose exec -T postgres pg_restore -U evg -d evg_restore --no-owner --exit-on-error --single-transaction < "$file"

# Quoi qu'il arrive ensuite, l'application redemarre.
trap 'docker compose up -d' EXIT
docker compose stop web app worker scheduler
# Filet de securite, sans supprimer d'anciennes sauvegardes.
docker compose start app
BACKUP_KEEP_DAYS=36500 BACKUP_KEEP_PHOTOS_DAYS=36500 bin/backup.sh
docker compose stop app
sql 'DROP DATABASE evg WITH (FORCE)'
sql 'ALTER DATABASE evg_restore RENAME TO evg'
# Une sauvegarde peut dater d'une version precedente.
docker compose run --rm -T app php artisan migrate --force
# Les photos absentes de l'archive sont conservees ; celles devenues inutiles seront nettoyees dans la journee.
if [ -e "$photos" ]; then
    docker compose run --rm -T app tar -C storage/app/private -xf - < "$photos"
else
    echo "Attention : $photos est introuvable, les photos n'ont pas ete restaurees." >&2
fi
echo "Restauration terminee."
