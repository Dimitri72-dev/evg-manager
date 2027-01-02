# EVG Manager

*Open source application for organizing bachelor parties.*

Application web libre et auto-hébergeable pour organiser un enterrement de vie de garçon : invitations, activités,
planning, budget et remboursements. Les participants y accèdent par un lien privé, sans créer de compte.

![Tableau de bord, espace d'un participant et budget, sur téléphone](docs/images/apercu.png)

- **Sans compte pour les invités** : un lien privé suffit pour répondre, voir le programme et savoir combien on doit.
- **Comptes au centime** : dépenses, cotisations et remboursements en peu de virements.
- **Surprises gardées** : ce que le futur marié ne doit pas voir ne lui est jamais envoyé.
- **Tout au même endroit** : planning, carte, chambres, voitures, tâches, sondages et photos.
- **Vos données chez vous** : ni publicité, ni mesure d'audience ; export et suppression automatique.

> **État : première version, 0.3.0.** L'application n'a pas encore servi à un véritable événement : gardez des sauvegardes et
> [signalez les problèmes](https://github.com/Dimitri72-dev/evg-manager/issues). L'interface est en
> français ; ses textes sont réunis dans un seul fichier pour permettre d'autres langues.

## Technologies

Laravel 13 (PHP 8.4+), Vue.js 3, TypeScript, Tailwind CSS, PostgreSQL 18, Docker Compose.

## Installation

Il faut un serveur Linux avec Docker, un nom de domaine et un compte SMTP. Voir
[Installer et exploiter EVG Manager](docs/DEPLOYMENT.md) : Docker Compose, HTTPS, sauvegardes et mises à jour.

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
- [API](docs/API.md) et sa [référence OpenAPI](backend/openapi.json)
- [Installation et exploitation](docs/DEPLOYMENT.md)
- [Roadmap et périmètre du MVP](docs/ROADMAP.md)
- [Journal des versions](CHANGELOG.md)
- [Contribuer](CONTRIBUTING.md)
- [Signaler une faille](SECURITY.md)

## Licence

[AGPL-3.0](LICENSE)
