#!/bin/sh
# Verifie la sauvegarde et la restauration sur une pile de TEST : ses donnees sont modifiees.
set -eu
cd "$(dirname "$0")/.."

# Execute une requete et n'affiche que son resultat.
query() {
    docker compose exec -T postgres psql -qAt -v ON_ERROR_STOP=1 -U evg -d evg -c "$1"
}
# Echoue avec un message si les deux valeurs different.
expect() {
    [ "$2" = "$3" ] || { echo "ECHEC, $1 : attendu $2, obtenu $3" >&2; exit 1; }
}

BACKUP_DIR=$(mktemp -d)
export BACKUP_DIR
query "INSERT INTO users (id, name, email, password, created_at) VALUES (gen_random_uuid(), 'Temoin', 'temoin@example.com', '', now()) ON CONFLICT DO NOTHING"
# Ecrit ou lit un fichier temoin dans le volume des photos.
photo() {
    docker compose exec -T app php -r "$1"
}
photo 'file_put_contents("storage/app/private/gallery/temoin.txt", "avant");'
before=$(query 'SELECT count(*) FROM users')
bin/backup.sh
dump=$(ls "$BACKUP_DIR"/evg-*.dump)
expect 'droits du fichier' 600 "$(stat -c %a "$dump")"

photo 'file_put_contents("storage/app/private/gallery/temoin.txt", "apres");'
query 'DELETE FROM event_members; DELETE FROM events; DELETE FROM users'
# Une archive abimee est refusee sans toucher a la base.
head -c 2000 "$dump" > "$BACKUP_DIR/abimee"
if echo restaurer | bin/restore.sh "$BACKUP_DIR/abimee"; then echo 'ECHEC : archive abimee acceptee' >&2; exit 1; fi
expect 'base intacte' 0 "$(query 'SELECT count(*) FROM users')"

echo restaurer | bin/restore.sh "$dump"
expect 'comptes restaures' "$before" "$(query 'SELECT count(*) FROM users')"
docker compose up -d --wait
expect 'photos restaurees' avant "$(photo 'readfile("storage/app/private/gallery/temoin.txt");')"
rm -r "$BACKUP_DIR"
echo 'Sauvegarde et restauration : OK'
