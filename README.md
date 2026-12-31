# EVG Manager

*Open source application for organizing bachelor parties.*

Application web libre et auto-hébergeable pour organiser un enterrement de vie de garçon : invitations, activités,
planning, budget et remboursements. Les participants y accèdent par un lien privé, sans créer de compte.

> **État : début du développement.** Les comptes et les événements existent ; l'application n'est pas encore utilisable.

## Technologies

Laravel 13 (PHP 8.4+), Vue.js 3, TypeScript, Tailwind CSS, PostgreSQL 18, Docker Compose.

## Développement

Prérequis : Docker avec Compose. Le mode [rootless](https://docs.docker.com/engine/security/rootless/) est conseillé.

```bash
cp .env.example .env    # puis adapter APP_UID et APP_GID (voir les commentaires)
docker compose -f docker-compose.dev.yml up -d
```

Le premier démarrage installe les dépendances et prend quelques minutes (`docker compose -f docker-compose.dev.yml logs -f setup vite`).

| Service | Adresse |
|---|---|
| Application | http://localhost:5173 |
| API | http://localhost:8081/api/v1/health |
| Emails envoyés | http://localhost:8025 |

Pour accéder à l'administration, inscrivez-vous puis accordez-vous le rôle :

```bash
docker compose -f docker-compose.dev.yml exec app php artisan evg:admin vous@example.com
```

Les commandes de test sont décrites dans [CONTRIBUTING.md](CONTRIBUTING.md).

## Documentation

- [Cahier des charges](PROJECT_SPEC.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Modèle de données](docs/DATABASE.md)
- [API](docs/API.md)
- [Roadmap et périmètre du MVP](docs/ROADMAP.md)
- [Contribuer](CONTRIBUTING.md)

## Licence

[AGPL-3.0](LICENSE)
