# EVG Manager
## Cahier des charges fonctionnel et technique

**Nom du projet :** EVG Manager  
**Type :** Application web open source  
**Licence envisagée :** AGPL-3.0  
**Objectif :** Concevoir une plateforme collaborative permettant d'organiser facilement un enterrement de vie de garçon (EVG), depuis les premières invitations jusqu'au bilan final des dépenses.

---

# 1. Vision du projet

EVG Manager est une application web responsive permettant à un ou plusieurs organisateurs de préparer un enterrement de vie de garçon.

L'application doit centraliser toutes les informations nécessaires à l'organisation :

- Gestion des participants.
- Invitations et confirmations de présence.
- Gestion des disponibilités.
- Organisation des activités.
- Gestion du budget et des cotisations.
- Suivi des dépenses communes.
- Répartition des remboursements.
- Planning détaillé.
- Hébergement et transports.
- Répartition des tâches.
- Communication avec les participants.
- Partage des informations pratiques.

L'application doit être accessible depuis un simple navigateur, notamment sur smartphone.

Les participants ne doivent pas obligatoirement créer un compte pour accéder aux informations de leur événement.

## Objectifs principaux

1. Simplifier l'organisation d'un EVG.
2. Centraliser les informations dans un espace unique.
3. Faciliter la collaboration entre organisateurs.
4. Donner de la visibilité aux participants.
5. Éviter les tableurs, groupes de discussion et calculs manuels dispersés.
6. Proposer une solution libre, gratuite et auto-hébergeable.
7. Construire un logiciel évolutif pouvant accueillir plusieurs événements et plusieurs organisateurs.

---

# 2. Stack technique

Privilégier des technologies modernes, stables et maintenables.

| Composant | Technologie |
|---|---|
| Backend | PHP 8.4+ |
| Framework backend | Laravel |
| Frontend | Vue.js 3 |
| Langage frontend | TypeScript |
| Bundler | Vite |
| CSS | Tailwind CSS |
| Base de données | PostgreSQL |
| API | REST / JSON |
| Authentification | Laravel Sanctum |
| Gestion des états | Pinia |
| Routage frontend | Vue Router |
| Cartographie | OpenStreetMap + Leaflet |
| Calendrier | FullCalendar |
| Graphiques | Chart.js |
| Tests backend | Pest |
| Tests frontend | Vitest |
| Tests E2E | Playwright |
| Déploiement | Docker Compose |
| Serveur web | Nginx |
| Stockage fichiers | Stockage local avec possibilité de S3/MinIO |

Utiliser les dernières versions stables compatibles entre elles au moment de l'initialisation du projet.

## Principes techniques

- Backend et frontend indépendants.
- Communication par API REST.
- Architecture modulaire.
- Typage strict avec TypeScript.
- Code documenté et maintenable.
- Tests automatisés.
- Déploiement reproductible.
- Pas de microservices dans la première version.

---

# 3. Architecture du projet

Organisation proposée en monorepo.

```text
evg-manager/
│
├── backend/
│   ├── app/
│   │   ├── Modules/
│   │   │   ├── Event/
│   │   │   ├── User/
│   │   │   ├── Participant/
│   │   │   ├── Invitation/
│   │   │   ├── Budget/
│   │   │   ├── Expense/
│   │   │   ├── Activity/
│   │   │   ├── Planning/
│   │   │   ├── Accommodation/
│   │   │   ├── Transport/
│   │   │   ├── Task/
│   │   │   ├── Poll/
│   │   │   └── Gallery/
│   │   ├── Http/
│   │   ├── Models/
│   │   └── Policies/
│   ├── database/
│   ├── routes/
│   ├── tests/
│   └── composer.json
│
├── frontend/
│   ├── src/
│   │   ├── assets/
│   │   ├── components/
│   │   ├── layouts/
│   │   ├── modules/
│   │   ├── router/
│   │   ├── services/
│   │   ├── stores/
│   │   ├── types/
│   │   ├── utils/
│   │   └── views/
│   ├── public/
│   ├── tests/
│   ├── package.json
│   └── vite.config.ts
│
├── docker/
│   ├── nginx/
│   ├── php/
│   └── postgres/
│
├── docs/
│
├── docker-compose.yml
├── docker-compose.dev.yml
├── docker-compose.prod.yml
├── .env.example
├── README.md
├── CONTRIBUTING.md
└── LICENSE
```

Cette organisation est indicative. Claude Code pourra proposer des ajustements cohérents avec les conventions Laravel et Vue.js.

---

# 4. Gestion des utilisateurs et des événements

L'application doit être multi-événements.

Un utilisateur peut :
- Créer plusieurs événements.
- Participer à plusieurs événements.
- Être organisateur d'un événement et participant d'un autre.
- Inviter d'autres organisateurs.

## Rôles

### Administrateur de la plateforme
- Gestion globale de la plateforme.
- Gestion des utilisateurs.
- Administration technique.

### Organisateur
- Création et configuration d'un EVG.
- Gestion des participants.
- Gestion du budget.
- Organisation des activités.
- Gestion du planning.
- Gestion des invitations.
- Gestion des autres organisateurs.

### Co-organisateur
- Accès aux fonctionnalités autorisées par l'organisateur principal.
- Participation à la préparation.
- Gestion des tâches.

### Participant
- Consultation des informations.
- Confirmation de présence.
- Réponse aux sondages.
- Consultation du planning.
- Consultation des informations pratiques.
- Consultation de sa participation financière.

Les participants doivent pouvoir accéder à leur événement sans créer obligatoirement un compte.

Prévoir un système de liens privés sécurisés et de jetons d'accès révocables.

---

# 5. Fonctionnalités détaillées

## 5.1 Tableau de bord

Créer un tableau de bord synthétique pour chaque événement.

Afficher :
- Nom de l'EVG.
- Date et lieu.
- Compte à rebours.
- Nombre de participants.
- Participants confirmés.
- Participants en attente.
- Budget prévisionnel.
- Dépenses engagées.
- Cotisations collectées.
- Prochaines échéances.
- Tâches à terminer.

Le tableau de bord doit permettre de visualiser rapidement l'état d'avancement de l'organisation.

## 5.2 Gestion des participants

Fonctionnalités :
- Ajouter un participant manuellement.
- Envoyer une invitation par email.
- Inviter via un lien partageable.
- Confirmation de présence.
- Refus de participation.
- Gestion des réponses en attente.
- Coordonnées.
- Informations utiles.
- Disponibilités.
- Commentaires internes.

Chaque participant dispose d'un statut :

- Invité.
- En attente.
- Confirmé.
- Refusé.

Prévoir une distinction entre les informations privées des organisateurs et celles visibles par les participants.

## 5.3 Gestion du budget

Créer un module financier complet.

### Budget prévisionnel

Catégories :
- Hébergement.
- Activités.
- Restaurants.
- Boissons.
- Transport.
- Courses.
- Cadeaux.
- Divers.

Afficher :
- Budget global.
- Budget par participant.
- Budget estimé par catégorie.
- Budget réellement dépensé.
- Reste disponible.

### Cotisations

- Définir une participation individuelle.
- Définir des participations différentes si nécessaire.
- Enregistrer les versements.
- Suivre les sommes restantes.
- Identifier les participants n'ayant pas encore payé.

### Dépenses

Chaque dépense comporte :
- Un libellé.
- Une catégorie.
- Un montant.
- Une date.
- Un payeur.
- Les participants concernés.
- Une description.
- Une pièce justificative facultative.

### Répartition des dépenses

Développer un algorithme permettant de calculer automatiquement les remboursements.

Exemple :

10 participants, plusieurs dépenses payées par différentes personnes.

L'application doit calculer :
- Ce que chaque participant doit réellement.
- Ce que chaque participant a déjà payé.
- Les soldes individuels.
- Les remboursements nécessaires.
- Le nombre minimal de transactions de remboursement lorsque possible.

Prévoir plusieurs méthodes de répartition :
- Équitable entre tous.
- Entre certains participants uniquement.
- Répartition personnalisée.

IMPORTANT : les montants doivent être stockés en centimes entiers afin d'éviter les erreurs d'arrondi.

L'application ne doit pas gérer directement les paiements bancaires dans sa première version. Elle doit uniquement assurer le suivi comptable des contributions et des dépenses.

## 5.4 Gestion des activités

Créer un catalogue d'activités pour chaque événement.

Chaque activité comporte :
- Nom.
- Description.
- Date et horaire.
- Durée.
- Adresse.
- Coordonnées GPS.
- Prix individuel.
- Prix global.
- Nombre minimum de participants.
- Nombre maximum de participants.
- Contact.
- Site Internet.
- Informations de réservation.
- Statut de réservation.

Exemples :
- Karting.
- Paintball.
- Escape game.
- Laser game.
- Accrobranche.
- Restaurant.
- Bar.
- Activités sportives.
- Activités insolites.

Possibilité de classer les activités et de les ajouter au planning.

## 5.5 Planning

Créer un planning chronologique.

Exemple :

Samedi :
- 09h00 : Rendez-vous.
- 10h00 : Départ pour la première activité.
- 12h30 : Restaurant.
- 15h00 : Activité surprise.
- 19h30 : Installation à l'hébergement.
- 21h00 : Dîner.
- 23h00 : Soirée.

Fonctionnalités :
- Vue journée.
- Vue week-end.
- Déplacement des activités.
- Gestion des horaires.
- Gestion des temps de déplacement.
- Adresse de chaque étape.
- Association d'une activité à un créneau.
- Export PDF.
- Export calendrier.

## 5.6 Hébergement

Gestion des logements :
- Nom.
- Adresse.
- Description.
- Prix.
- Dates d'arrivée et de départ.
- Nombre de couchages.
- Coordonnées du propriétaire.
- Informations de réservation.
- Informations d'accès.

Prévoir une gestion des chambres et de leur attribution aux participants.

## 5.7 Transport

Gestion des déplacements :
- Véhicules.
- Conducteurs.
- Places disponibles.
- Passagers.
- Points de rendez-vous.
- Covoiturage.
- Adresses de départ et d'arrivée.

Possibilité d'afficher les déplacements sur une carte.

## 5.8 Gestion des tâches

Créer un module de gestion des tâches.

Chaque tâche possède :
- Un titre.
- Une description.
- Un responsable.
- Une échéance.
- Un statut.
- Une priorité.

Statuts :
- À faire.
- En cours.
- Terminée.

Exemples :
- Réserver le logement.
- Réserver le restaurant.
- Organiser les activités.
- Acheter les accessoires.
- Préparer les surprises.
- Collecter les cotisations.

## 5.9 Sondages

Permettre aux organisateurs de créer des sondages.

Exemples :
- Choisir une date.
- Choisir une activité.
- Choisir un restaurant.
- Choisir un thème.
- Choisir une destination.

Fonctionnalités :
- Choix unique ou multiple.
- Date limite de réponse.
- Votes anonymes ou nominatifs.
- Affichage des résultats.
- Possibilité de modifier sa réponse.

## 5.10 Espace participants

Créer une interface publique privée accessible via un lien sécurisé.

Les participants doivent pouvoir consulter :
- Date et lieu.
- Programme.
- Activités.
- Informations pratiques.
- Hébergement.
- Transport.
- Participation financière.
- Sondages.
- Contacts utiles.

Interface pensée prioritairement pour les smartphones.

## 5.11 Galerie photos

Prévoir un espace de partage de photos après l'événement.

Fonctionnalités :
- Ajout de photos.
- Affichage en galerie.
- Téléchargement.
- Suppression par les personnes autorisées.
- Contrôle des accès.

Prévoir des limites de taille et de formats de fichiers.

---

# 6. Interface utilisateur et expérience

L'application doit avoir un design moderne, convivial et intuitif.

## Principes graphiques

- Design moderne.
- Interface épurée.
- Responsive design.
- Mobile-first.
- Navigation intuitive.
- Tableaux de bord visuels.
- Cartes d'informations.
- Couleurs cohérentes.
- Typographie lisible.

Éviter une interface trop administrative.

L'application doit donner envie de préparer un événement festif.

## Navigation principale

- Tableau de bord.
- Participants.
- Budget.
- Activités.
- Planning.
- Hébergement.
- Transport.
- Tâches.
- Sondages.
- Galerie.
- Paramètres.

Prévoir une navigation simplifiée pour les participants.

---

# 7. Sécurité et confidentialité

La sécurité est un élément fondamental.

Exigences :
- Authentification sécurisée.
- Gestion des rôles et permissions.
- Isolation des événements.
- Protection contre les accès non autorisés.
- Protection CSRF.
- Protection XSS.
- Validation systématique des données.
- Limitation des tentatives de connexion.
- Liens d'invitation sécurisés.
- Jetons révocables.
- Gestion des fichiers téléversés.
- Journalisation des actions sensibles.

Un organisateur ne doit jamais pouvoir accéder aux données privées d'un événement dont il ne fait pas partie.

Prévoir une approche conforme au RGPD :
- Consentement lorsque nécessaire.
- Politique de confidentialité.
- Export des données.
- Suppression des données.
- Durée de conservation configurable.
- Suppression des événements.

---

# 8. API REST

Le backend Laravel expose une API REST versionnée.

Prévoir une organisation de type :

```text
/api/v1/auth
/api/v1/users
/api/v1/events
/api/v1/events/{event}/participants
/api/v1/events/{event}/invitations
/api/v1/events/{event}/budget
/api/v1/events/{event}/expenses
/api/v1/events/{event}/activities
/api/v1/events/{event}/planning
/api/v1/events/{event}/accommodation
/api/v1/events/{event}/transport
/api/v1/events/{event}/tasks
/api/v1/events/{event}/polls
/api/v1/events/{event}/gallery
```

Prévoir :
- Pagination.
- Filtres.
- Tri.
- Validation.
- Gestion cohérente des erreurs.
- Documentation OpenAPI.

Utiliser des Form Requests, Resources et Policies Laravel.

---

# 9. Frontend Vue.js

Utiliser :
- Vue.js 3 avec Composition API.
- TypeScript en mode strict.
- Pinia.
- Vue Router.
- Vite.
- Tailwind CSS.

Organiser le frontend par modules fonctionnels.

Chaque module doit pouvoir contenir :
- Ses composants.
- Ses vues.
- Ses types TypeScript.
- Ses services API.
- Ses tests.

Éviter les composants trop volumineux.

Centraliser les appels API et la gestion des erreurs.

Prévoir des états de chargement, des messages de confirmation et des retours utilisateur accessibles.

---

# 10. Docker et déploiement

L'application doit pouvoir être installée facilement sur un VPS.

Prévoir Docker Compose avec :

- Backend PHP-FPM.
- Nginx.
- PostgreSQL.
- Frontend compilé.
- Worker Laravel pour les tâches asynchrones.

## Développement

Le frontend utilise le serveur Vite avec Hot Module Replacement.

Commandes envisagées :

```bash
docker compose -f docker-compose.dev.yml up -d
```

Le backend et le frontend doivent pouvoir être développés indépendamment.

## Production

Le frontend est compilé avec Vite :

```bash
npm run build
```

Les fichiers générés sont intégrés à l'image de production.

Le serveur Nginx sert les ressources statiques et transmet les requêtes API au backend Laravel.

Prévoir :
- Configuration par variables d'environnement.
- Migrations de base de données.
- Commandes d'installation.
- Sauvegardes PostgreSQL.
- Gestion des fichiers utilisateurs.
- Procédure de mise à jour.
- Health checks.

---

# 11. Application PWA

À terme, l'application doit pouvoir être installée sur smartphone.

Fonctionnalités :
- Installation depuis le navigateur.
- Icône sur l'écran d'accueil.
- Interface adaptée au mobile.
- Mode hors ligne limité aux informations déjà consultées.
- Notifications lorsque le navigateur et les permissions le permettent.

La PWA ne doit pas être une priorité du MVP.

---

# 12. Tests et qualité

Mettre en place une stratégie de tests dès le début.

## Backend

Utiliser Pest pour :
- Tests des endpoints API.
- Tests des permissions.
- Tests des participants.
- Tests financiers.
- Tests de répartition des dépenses.
- Tests des invitations.
- Tests d'isolation des événements.

## Frontend

Utiliser Vitest pour :
- Composants.
- Stores Pinia.
- Services API.
- Fonctions utilitaires.
- Calculs financiers.

## Tests E2E

Utiliser Playwright pour tester les parcours essentiels :

1. Création d'un compte.
2. Création d'un événement.
3. Invitation des participants.
4. Confirmation de présence.
5. Ajout d'une activité.
6. Création d'une dépense.
7. Calcul des remboursements.
8. Consultation du planning.

---

# 13. Roadmap de développement

Ne pas développer toutes les fonctionnalités simultanément.

Procéder par étapes.

## Phase 1 : Initialisation

- Création du dépôt Git.
- Initialisation Laravel.
- Initialisation Vue.js.
- Configuration TypeScript.
- Configuration Vite.
- Configuration Tailwind CSS.
- Configuration PostgreSQL.
- Configuration Docker.
- Mise en place des tests.
- Documentation initiale.

## Phase 2 : Fondations

- Authentification.
- Gestion des utilisateurs.
- Gestion des événements.
- Gestion des rôles.
- Isolation des événements.
- Tableau de bord.

## Phase 3 : Organisation

- Gestion des participants.
- Invitations.
- Confirmations de présence.
- Gestion des disponibilités.
- Gestion des activités.
- Planning.

## Phase 4 : Budget

- Budget prévisionnel.
- Cotisations.
- Dépenses.
- Répartition des dépenses.
- Calcul des remboursements.
- Visualisation financière.

## Phase 5 : Collaboration

- Gestion des tâches.
- Co-organisateurs.
- Sondages.
- Hébergement.
- Transport.

## Phase 6 : Expérience participants

- Espace privé.
- Interface mobile.
- Notifications email.
- Informations pratiques.
- Galerie photos.

## Phase 7 : Publication open source

- Documentation complète.
- Guide d'installation.
- Documentation API.
- Guide de contribution.
- Licence AGPL-3.0.
- Images Docker.
- Procédure de mise à jour.
- Publication du dépôt GitHub.

---

# 14. Principes de développement pour Claude Code

Respecter impérativement les règles suivantes :

1. Ne pas développer toute l'application en une seule fois.
2. Commencer par analyser le cahier des charges.
3. Proposer une architecture technique détaillée.
4. Identifier les éventuelles incohérences.
5. Présenter les modèles de données avant leur implémentation.
6. Développer progressivement par modules.
7. Respecter les conventions Laravel et Vue.js.
8. Écrire les tests associés aux fonctionnalités.
9. Ne pas dupliquer la logique métier entre frontend et backend.
10. Centraliser les règles de calcul financier dans le backend.
11. Vérifier systématiquement les permissions.
12. Documenter les endpoints API.
13. Ne pas introduire de dépendances inutiles.
14. Privilégier les solutions open source.
15. Maintenir une documentation technique à jour.

Chaque fonctionnalité doit être considérée comme terminée uniquement lorsque :
- Son implémentation est complète.
- Ses tests passent.
- Les permissions sont vérifiées.
- Son interface est fonctionnelle.
- Sa documentation est à jour.

---

# 15. Première mission confiée à Claude Code

Avant de commencer le développement, effectuer les tâches suivantes :

### Étape 1 : Analyse

Analyser intégralement ce cahier des charges.

Identifier :
- Les fonctionnalités principales.
- Les dépendances entre modules.
- Les risques techniques.
- Les choix architecturaux à confirmer.

### Étape 2 : Architecture

Proposer :
- Une architecture Laravel détaillée.
- Une architecture Vue.js détaillée.
- Le modèle de données relationnel.
- Les relations entre les entités.
- Les principaux endpoints API.
- L'organisation Docker.

### Étape 3 : Découpage

Créer un backlog de développement organisé en :
- Épics.
- Fonctionnalités.
- Tâches techniques.
- Critères d'acceptation.

Identifier clairement le périmètre du MVP.

### Étape 4 : Documentation

Créer :
- README.md
- ARCHITECTURE.md
- DATABASE.md
- API.md
- ROADMAP.md
- CONTRIBUTING.md

### Étape 5 : Validation

Présenter les propositions et attendre la validation avant de commencer l'implémentation.

---

# 16. Objectif final

Construire un logiciel open source moderne, simple à installer, agréable à utiliser et suffisamment complet pour organiser un EVG de quelques participants comme un événement réunissant plusieurs dizaines de personnes.

L'application devra pouvoir évoluer vers d'autres types d'événements à terme, sans perdre son identité initiale.

La priorité reste de proposer une excellente expérience d'organisation d'EVG.
