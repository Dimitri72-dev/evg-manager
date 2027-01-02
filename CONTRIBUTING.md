# Contribuer

L'installation est décrite dans le [README](README.md#développement).

## Avant de commencer

Ouvrez un ticket avant tout changement important, et vérifiez qu'il s'inscrit dans la [roadmap](docs/ROADMAP.md).
Une faille de sécurité ne doit pas être décrite dans un ticket public : voir [SECURITY.md](SECURITY.md).

## Règles de code

- Fichiers en UTF-8. Identifiants en anglais ; commentaires en français, sans accents.
- PHPDoc et JSDoc obligatoires sur les classes, méthodes et fonctions exportées.
- PHP : `declare(strict_types=1)`, style Pint, analyse Larastan. TypeScript : mode strict, pas de `any`.
- Montants en centimes entiers, jamais en nombres flottants.
- Tout calcul financier et tout contrôle de droits se fait dans le backend.
- Aucun texte d'interface en dur : passer par les fichiers de langue.
- Une nouvelle dépendance doit être justifiée et compatible avec l'AGPL-3.0.

## Tests

Chaque fonctionnalité est livrée avec ses tests. Toute route d'événement est testée pour un membre autorisé, un membre
sans permission et un non-membre.

Backend, dans le conteneur (`docker compose -f docker-compose.dev.yml exec app <commande>`) :

```bash
php artisan test      # Pest, sur la base evg_test
composer lint         # style (composer format pour corriger)
composer analyse      # Larastan
composer openapi      # régénère openapi.json après un changement de l'API ; la CI vérifie qu'il est à jour
```

Frontend, dans `frontend/` (Node.js 24) :

```bash
npm test              # Vitest
npm run lint
npm run build         # types et compilation
npm run test:e2e      # Playwright, environnement Docker démarré
```

Ces parcours tournent aussi sur les images de production (`docker-compose.yml` et `docker/compose.e2e.yml`), avec
`E2E_BASE_URL` ; voir la tâche `production` de `.github/workflows/ci.yml`. `docker/test-restore.sh` modifie les données : ne
l'utilisez que sur une pile de test.

L'API de Mailpit (port 8025) sert à lire les emails pendant ces tests. Playwright demande un navigateur : `npx playwright install chromium`, ou `PLAYWRIGHT_CHANNEL=chrome` pour utiliser Chrome.

## Proposer une modification

1. Créer une branche depuis `main` (`feat/...`, `fix/...`, `docs/...`).
2. Mettre à jour la documentation concernée.
3. Ouvrir une pull request ciblée, avec l'intégration continue au vert.

## Publier une version

1. Sur une branche : dater la version dans [CHANGELOG.md](CHANGELOG.md), puis fusionner.
2. Depuis `main` à jour : `git tag -a v0.3.0 -m "EVG Manager 0.3.0"`, puis `git push origin v0.3.0`.
3. `.github/workflows/release.yml` rejoue tous les contrôles, publie les images sur GHCR et crée la version GitHub.
4. À la toute première publication, vérifier dans les réglages des deux paquets que leur visibilité est publique.

Les contributions sont publiées sous licence [AGPL-3.0](LICENSE).
