# Installer et exploiter EVG Manager

Ce guide installe l'application sur un serveur Linux, derrière un proxy inverse qui assure le HTTPS.

## 1. Prérequis

- Docker avec Compose 2.24 ou plus récent ; le mode [rootless](https://docs.docker.com/engine/security/rootless/) convient.
- Un nom de domaine qui pointe vers le serveur.
- Un compte SMTP : sans email, personne ne peut activer son compte.

## 2. Installation

Choisissez la dernière [version publiée](https://github.com/Dimitri72-dev/evg-manager/releases), ici `v0.3.0` :

```bash
git clone --branch v0.3.0 https://github.com/Dimitri72-dev/evg-manager.git && cd evg-manager
cp .env.production.example .env && chmod 600 .env
```

Remplissez `.env` (chaque variable y est expliquée), avec `EVG_VERSION=0.3.0`, puis :

```bash
docker compose pull        # images prêtes à l'emploi, pour amd64 et arm64
docker compose run --rm app php artisan migrate --force
docker compose up -d --wait
```

Pour construire les images vous-même, remplacez `docker compose pull` par `docker compose build` et donnez à `EVG_VERSION` un nom
à vous, par exemple `perso`. C'est nécessaire si vous modifiez le code, le serveur de cartes ou `SOURCE_URL`.

L'application écoute sur `127.0.0.1:8080` seulement. Les migrations ne sont jamais lancées au démarrage.

Conservez une copie de `APP_KEY` hors du serveur, dans un gestionnaire de mots de passe.

## 3. Proxy inverse et HTTPS

Le HTTPS est obligatoire : les cookies de session ne circulent pas sans lui. Avec [Caddy](https://caddyserver.com), qui
obtient et renouvelle le certificat, `/etc/caddy/Caddyfile` se réduit à :

```text
evg.example.com {
    header Strict-Transport-Security "max-age=31536000"
    reverse_proxy 127.0.0.1:8080
}
```

Avec Nginx, dans le bloc `server` qui porte le certificat :

```nginx
location / {
    proxy_pass http://127.0.0.1:8080;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}
```

Nginx refuse par défaut les envois de plus de 1 Mo : ajoutez `client_max_body_size 12m;` pour les photos. Caddy n'a pas cette limite.

L'application retient la **dernière** adresse de `X-Forwarded-For`, celle qu'ajoute votre proxy. Elle sert à limiter les
tentatives de connexion : avec un second proxy en amont (CDN), tous les visiteurs partageraient la même limite.

## 4. Premier administrateur

Inscrivez-vous dans l'application, puis :

```bash
docker compose exec app php artisan evg:admin vous@example.com
```

## 5. Sauvegarde et restauration

```bash
bin/backup.sh                                    # écrit backups/evg-<date>.dump (base) et .photos.tar (photos et justificatifs)
bin/restore.sh backups/evg-20270101-030000.dump  # remplace toutes les données et remet les photos
```

- Les sauvegardes de plus de 14 jours sont supprimées (`BACKUP_KEEP_DAYS`). `BACKUP_DIR` change leur dossier.
- Les photos sont copiées **en entier** à chaque sauvegarde, et gardées 3 jours seulement (`BACKUP_KEEP_PHOTOS_DAYS`). Prévoyez la
  place : une galerie pleine (500 photos) pèse environ 0,5 Go, donc jusqu'à 2 Go avec ses copies.
  Les justificatifs de dépenses s'y ajoutent : 200 Mo au plus par événement (`RECEIPTS_MAX_MB`).
- Gardez le `.photos.tar` à côté du `.dump` de même date : la restauration le cherche là, et avertit s'il manque.
- Elles contiennent des données personnelles **non chiffrées** : limitez leur accès et chiffrez les copies.
- Une donnée supprimée dans l'application subsiste dans les sauvegardes jusqu'à leur expiration.
- La restauration charge d'abord l'archive à part : si elle est illisible, la base actuelle reste intacte. Elle sauvegarde
  ensuite la base actuelle avant de la remplacer. Tous les utilisateurs devront se reconnecter.

Chaque nuit, par `crontab -e` :

```text
0 3 * * * /chemin/vers/evg-manager/bin/backup.sh
```

Copiez aussi ces fichiers sur une autre machine, et essayez une restauration de temps en temps.

## 6. Mise à jour

Lisez d'abord le [journal des versions](../CHANGELOG.md), puis remplacez `v0.4.0` par la version voulue :

```bash
bin/backup.sh
git fetch --tags && git checkout v0.4.0
# Dans .env : EVG_VERSION=0.4.0, et les nouvelles variables de .env.production.example
docker compose pull        # ou : docker compose build --pull
docker compose run --rm app php artisan migrate --force
docker compose up -d --wait
docker image prune
```

Pour revenir en arrière : `git checkout <version précédente>`, l'ancien `EVG_VERSION` dans `.env`, `docker compose pull`, puis
restaurez la sauvegarde.

## 7. Surveillance

- `GET /api/v1/health` renvoie 200, ou 503 si la base est injoignable.
- `docker compose ps` montre l'état des services ; `docker compose logs -f app worker` montre les erreurs.
- Les emails en échec définitif : `docker compose exec app php artisan queue:failed`.

## 8. Version modifiée

La licence AGPL-3.0 demande d'offrir le code source **de la version en service** à ses utilisateurs. Si vous modifiez
l'application, publiez votre code et indiquez son adresse dans `SOURCE_URL`, puis reconstruisez les images.

## 9. Données personnelles

En installant l'application pour d'autres, vous devenez responsable de leurs données au sens du RGPD :

- Renseignez `PRIVACY_CONTROLLER` et `PRIVACY_CONTACT`. Ils sont **publics**, sur la page `/confidentialite`.
- Relisez cette page : elle décrit le fonctionnement de l'application, pas vos propres choix (hébergeur, service d'emails, copies de
  sauvegarde), et ne remplace pas un avis juridique.
- `EVENT_RETENTION_DAYS` règle la suppression automatique des événements (365 jours après leur fin). Le service `scheduler` doit tourner,
  et l'envoi des emails fonctionner : sans avertissement envoyé, rien n'est supprimé.
- Une restauration fait réapparaître les données supprimées depuis la sauvegarde.

## 10. Carte

Les images de carte viennent par défaut des serveurs d'OpenStreetMap, financés par des dons : leur usage est toléré pour un petit
trafic, sans garantie, selon leurs [conditions](https://operations.osmfoundation.org/policies/tiles/). Pour en changer,
renseignez `MAP_TILE_URL` et `MAP_CREDIT`, puis reconstruisez les images : la CSP est mise à jour en même temps.
