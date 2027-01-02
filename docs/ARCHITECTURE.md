# Architecture

> Statut : **validé le 31/12/2026**.
> Voir aussi : [DATABASE.md](DATABASE.md), [API.md](API.md), [ROADMAP.md](ROADMAP.md).

## 1. Analyse du cahier des charges

### 1.1 Dépendances entre modules

```text
User ──> Event ──> Participant ──┬──> Finance
                                 ├──> Activity ──> Planning
                                 ├──> Accommodation, Transport
                                 └──> Task, Poll, Gallery
```

`Event` et `Participant` sont le socle : tous les autres modules en dépendent, et ne dépendent
presque pas les uns des autres. Le tableau de bord ne fait que lire les autres modules ; il
s'enrichit donc à chaque phase.

### 1.2 Manques et incohérences relevés

| # | Constat | Proposition |
|---|---|---|
| 1 | **Le futur marié n'est jamais mentionné.** Or il ne doit pas voir les surprises, et en général il ne paie pas. | Marqueur `is_honoree` sur le participant, exclu par défaut des dépenses partagées ; niveau de visibilité sur les contenus (§ 5.3). |
| 2 | Cotisations et dépenses forment deux comptabilités séparées, alors que les remboursements dépendent des deux. | Modèle unique : une cotisation est un transfert vers le trésorier (§ 6). |
| 3 | Statuts « Invité » et « En attente » non distingués. | `invited` : n'a pas encore ouvert son lien. `pending` : l'a ouvert sans trancher. |
| 4 | La confirmation sans compte est en phase 3, l'accès par lien en phase 6. | Lien privé, réponse et page minimale dès la phase 3 ; la phase 6 enrichit l'espace. |
| 5 | Les invitations par email sont en phase 3, les emails en phase 6. | Envoi d'emails et worker dès la phase 3 ; rappels automatiques en phase 6. |
| 6 | Rôles en phase 2, co-organisateurs en phase 5. | Table des membres dès la phase 2, permissions fines en phase 5. |
| 7 | Une activité a une date, un créneau de planning aussi. | L'horaire n'existe que dans le planning ; l'activité reste une fiche de catalogue. |
| 8 | « Disponibilités » et sondage « Choisir une date » se recouvrent. | Dates candidates avec réponse oui / non / peut-être ; les sondages couvrent le reste. |
| 9 | Vitest doit tester les « calculs financiers », mais ceux-ci doivent rester côté backend (§ 14). | Le frontend ne teste que la saisie et le formatage des montants. |
| 10 | `Modules/` coexiste avec `Models/` et `Policies/` globaux. | Tout ranger dans les modules. |
| 11 | `docker compose -f docker-compose.dev.yml up` ignore `docker-compose.yml`. | Deux fichiers autonomes : production et développement. |
| 12 | Votes anonymes mais modifiables : le serveur doit donc connaître le votant. | Anonymat vis-à-vis des utilisateurs, y compris les organisateurs, mais pas de l'hébergeur ; l'indiquer dans l'interface. |

### 1.3 Risques techniques

| Risque | Réponse |
|---|---|
| Fuite de données entre événements | Quatre barrières indépendantes (§ 5.2) et un test qui parcourt toutes les routes. |
| Erreurs d'arrondi et soldes faux | Centimes entiers, invariant « somme des soldes = 0 », tests sur données aléatoires. |
| Minimisation des remboursements (problème NP-difficile) | Calcul exact jusqu'à 15 soldes non nuls, algorithme glouton au-delà. |
| Lien privé transféré ou divulgué | Révocation, expiration, droits limités au participant concerné. |
| Photos : volume, HEIC des iPhone, position GPS dans les EXIF | Quotas, réencodage, suppression des métadonnées. Module placé en fin de roadmap. |
| Règles d'usage des tuiles et du géocodage OpenStreetMap | URL configurables, attribution affichée, aucun géocodage automatique au MVP. |
| Compatibilité de TypeScript 7 avec ESLint | Vérifiée : `typescript-eslint` exige une version < 6.1. Projet en 6.0, passage à la 7 dès que possible. |

## 2. Versions retenues

Versions stables relevées le 31/12/2026.

| Composant | Version | Remarque |
|---|---|---|
| PHP | 8.5 (minimum 8.4.1) | Le support actif de PHP 8.4 se termine le 31/12/2026 (sécurité jusqu'à fin 2028). |
| Laravel / Sanctum | 13 / 4 | |
| PostgreSQL | 18 | La 19 n'a que six semaines ; migration ultérieure possible. |
| Node.js | 24 LTS | Compilation et développement uniquement. |
| Vue / Vue Router / Pinia | 3.5 / 5 / 4 | |
| Vite / Vitest | 8 / 5 | |
| TypeScript | 6.0 | La 7 n'est pas encore prise en charge par `typescript-eslint`. |
| Tailwind CSS | 4 | |
| Pest / Larastan / Pint | 5 / 3 / 1 | Tests, analyse statique, style. |
| Playwright | 1.x | |
| Nginx | 1.30 (stable) | |

FullCalendar 7 (licence MIT, sans les plugins premium) n'est chargé qu'à l'ouverture de la vue calendrier. Il n'injecte pas de
style : la CSP reste stricte. dompdf 3 (LGPL 2.1) produit le PDF, sans accès au réseau ni script. L'export ICS est écrit
sans dépendance. Chart.js ne sera installé qu'avec la fonctionnalité qui l'utilise.

Leaflet 1.9 (BSD) affiche la carte. Le serveur d'images (`MAP_TILE_URL`, OpenStreetMap par défaut) reçoit l'adresse IP du
visiteur : rien ne lui est demandé avant un clic, et la CSP n'autorise que lui, pour les images seulement. Les repères sont posés
à la main : aucune adresse n'est envoyée à un service de recherche.

## 3. Backend

```text
backend/app/
├── Modules/
│   ├── User/           comptes, authentification, administration
│   ├── Event/          événements, membres, tableau de bord
│   ├── Participant/    participants, invitations, liens privés
│   ├── Availability/   dates candidates, disponibilités
│   ├── Finance/        budget, cotisations, dépenses, soldes
│   ├── Activity/       catalogue
│   ├── Planning/       créneaux, exports
│   ├── Accommodation/  Transport/  Task/  Poll/  Gallery/
│   ├── Privacy/        exports de données, purge, confidentialité
└── Shared/             éléments réellement communs (journal d'audit, montants)
```

`Budget` et `Expense` sont réunis dans `Finance`, `Invitation` rejoint `Participant` : ces couples
partagent les mêmes règles.

Contenu type d'un module, créé seulement si nécessaire :

```text
Finance/
├── Actions/       un cas d'usage par classe (CreateExpense...)
├── Domain/        calcul pur, sans base ni framework (ExpenseSplitter, SettlementCalculator)
├── Enums/  Models/  Policies/
├── Http/          Controllers, Requests, Resources
└── routes.php
```

- Contrôleur mince : Form Request (validation) → Policy (droits) → Action → Resource.
- Pas de couche Repository : Eloquent suffit.
- Pas de paquet de modules : de simples espaces de noms PSR-4 ; `routes/api.php` charge le `routes.php` de chaque module.
- Un module n'écrit jamais dans les tables d'un autre ; il passe par ses Actions.
- File d'attente, cache et sessions en base : pas de Redis au départ.

## 4. Frontend

```text
frontend/src/
├── modules/<module>/   api.ts, types.ts, components/, views/, routes.ts, tests
├── components/         composants d'interface génériques
├── layouts/            OrganizerLayout, GuestLayout, AuthLayout
├── services/http.ts    client HTTP unique : CSRF, erreurs, 401
├── stores/             session, événement courant, notifications
├── router/  i18n/  utils/
```

- Client HTTP basé sur `fetch`, sans Axios.
- Pinia sert à l'état partagé ; les données d'une seule vue restent dans un composable.
- Les droits renvoyés par l'API (`can`) pilotent l'affichage. Le serveur reste seul juge.
- `v-html` interdit par règle ESLint.
- Textes dans des fichiers de langue dès le départ (`vue-i18n`), français seul au MVP.
- L'espace participant est chargé séparément pour rester léger sur mobile.

## 5. Sécurité

### 5.1 Authentification

**Utilisateurs** : Sanctum en mode SPA, avec cookie de session `HttpOnly`, `Secure`, `SameSite=Lax`
et protection CSRF ; les requêtes d'une autre origine n'obtiennent pas de session. Aucun jeton dans `localStorage`. Frontend et API sont servis par le même domaine :
le code est indépendant, le déploiement commun.

Inscription : l'utilisateur donne son nom et son email, puis choisit son mot de passe grâce au lien reçu (valable
60 minutes, à usage unique). L'adresse est donc toujours vérifiée, et nul ne peut réserver celle d'un autre avec son propre
mot de passe. « Mot de passe oublié » suit le même chemin. Ces demandes sont traitées en file d'attente : ni la réponse ni
sa durée ne révèlent si un compte existe.

Changer de mot de passe ferme toutes les autres sessions. Cinq échecs de connexion bloquent le couple email et adresse IP
pendant une minute ; un tiers ne peut donc pas verrouiller le compte d'autrui.

**Participants sans compte** :

1. L'organisateur génère un lien `https://hote/i#<jeton>` (256 bits aléatoires).
   Après `#`, le jeton n'est transmis ni aux journaux Nginx ni dans l'en-tête `Referer`.
2. Le frontend l'échange par `POST /api/v1/guest/session` contre un cookie chiffré et `HttpOnly`, valable autant que le
   lien et limité à `/api/v1/guest`, puis l'efface de la barre d'adresse. Le participant peut ainsi revenir sans son lien.
3. Seule l'empreinte SHA-256 est stockée. Le lien n'est donc affiché qu'une fois ; en créer un nouveau
   n'invalide pas les précédents, sauf révocation demandée.
4. Un lien expire au bout de `ACCESS_LINK_DAYS` (365 jours). Révocation et expiration sont vérifiées à **chaque requête**, pas seulement à l'ouverture.

**Futur marié** : aucun lien par défaut. L'organisateur peut lui en créer un après confirmation explicite, contrôlée par
l'API. Désigner un participant comme futur marié révoque ses liens existants. Son espace ne contient que le nom et les dates
de l'événement : lieu, description et informations pratiques pourraient trahir une surprise.

**Invitations par email** : le worker crée le lien au moment de l'envoi ; son jeton ne passe donc jamais par la file
d'attente. Après trois essais infructueux, le lien est révoqué et l'échec affiché à l'organisateur. « Envoyée » signifie
acceptée par le serveur d'envoi : un rejet ultérieur (adresse inexistante chez un autre fournisseur) n'est pas détecté.
Le futur marié n'est jamais invité par email. Les envois sont limités par jour, par organisateur et par destinataire.

**Lien de groupe** : `/rejoindre#<jeton>`, révocable, valable `JOIN_LINK_DAYS` (30 jours) et 100 demandes. Il ne montre que le nom
de l'événement et permet de demander à participer. La réponse est la même que l'adresse soit connue ou non, pour ne révéler
aucun participant. Une fois la demande acceptée, le lien privé part par email : seul le titulaire de l'adresse le reçoit.
Une demande portant l'adresse du futur marié ou d'un organisateur ne peut pas être acceptée.

### 5.2 Isolation des événements

1. **Chargement par l'appartenance** : `{event}` n'est résolu que parmi les événements de l'utilisateur connecté
   (`EventServiceProvider`). Pour un non-membre, la réponse 404 est identique à celle d'un événement inexistant, même si une
   route oublie son contrôle d'accès.
2. **Liaisons imbriquées** (`scopeBindings`) : `/events/A/expenses/<dépense de B>` renvoie 404.
3. **Policies** : rôle et permission vérifiés pour chaque action.
4. **Base de données** : clés étrangères composites `(event_id, x_id)` interdisant tout lien entre deux événements.

Un test parcourt toutes les routes contenant `{event}` et échoue si l'une répond à un non-membre :
une route ajoutée sans protection casse donc l'intégration continue.

### 5.3 Rôles et visibilité

| Rôle | Portée | Droits |
|---|---|---|
| `admin` | Plateforme | Comptes et administration ; **pas** d'accès au contenu des événements. |
| `owner` | Événement | Organisateur principal, unique : tous les droits, dont la suppression. |
| `co_organizer` | Événement | Consultation de tout l'événement ; modification selon ses permissions : `details`, `participants`, `program`, `logistics`, `finances`. |
| Participant | Événement | Lecture des contenus publiés, réponses, ses propres finances. |

Les tâches sont ouvertes à tous les organisateurs, et invisibles des participants.

Les sondages relèvent de la permission `program` ; tout organisateur peut voter. Un participant ne voit jamais les votants.
Pour un vote anonyme :

- pendant le vote, seul le nombre de votants est visible, car l'évolution des totaux trahirait chaque vote ;
- l'API ne relit son choix à personne, pas même au votant : un organisateur peut ouvrir son espace avec un nouveau lien ;
- à la clôture, définitive, les totaux sont figés et les votes effacés ; sous 3 votants, le détail n'est pas publié ;
- l'hébergeur peut lire les votes en base jusqu'à la clôture, puis dans les sauvegardes antérieures ;
- un organisateur malveillant qui voterait avec des participants fictifs pourrait déduire le vote restant.

Seul l'`owner` gère les co-organisateurs. Une invitation vise une adresse email et ne contient aucun jeton : elle n'apparaît
que dans le compte qui a confirmé cette adresse, pendant 30 jours. Celle du futur marié est refusée. Un test vérifie que
chaque route d'écriture d'un événement exige un droit précis. Retirer un co-organisateur coupe son accès dès la requête
suivante, mais ne révoque pas les liens privés de participants qu'il a pu créer.

Visibilité des contenus : `organizers`, `participants` (**tous sauf le futur marié**, valeur par défaut) ou
`everyone`. Le filtrage se fait dans la requête SQL (`GuestSchedule`) : une étape
n'est montrée que si elle et son activité sont toutes deux visibles. Les notes internes sont absentes des Resources destinées
aux participants, et non simplement masquées à l'écran.

Le rôle `admin` ne s'accorde qu'en ligne de commande (`php artisan evg:admin <email>`, `--revoke` pour le retirer), jamais
par l'API. Un compte désactivé est exclu par le fournisseur d'utilisateurs (`UserServiceProvider`) : connexion, sessions
ouvertes, « rester connecté » et liens de mot de passe cessent tous de fonctionner. Ses événements sont conservés.

### 5.4 Autres mesures

- Emails : toute valeur saisie par un utilisateur passe par `App\Shared\Mail\SafeText`, car leur corps est du Markdown.
- Rappels par email (`FindReminders`) : désactivés par défaut ; au plus 2 relances à 7 jours d'intervalle, puis 1 rappel dans les
  3 jours avant l'événement ; 1 par jour et par adresse, tous événements confondus ; entre 9 h et 19 h au lieu de l'événement.
  Jamais au futur marié, ni à une personne dont l'accès est révoqué, ni si le compte de l'organisateur principal est désactivé.
  Un lien privé ne part que vers l'adresse invitée par l'organisateur, pas vers celle saisie par le participant.
- Désinscription par un jeton signé qui ne permet rien d'autre, en `POST` seulement, compatible avec le bouton des messageries
  (RFC 8058). Il figure dans l'URL de cet appel, donc dans les journaux du serveur web. Changer `APP_KEY` invalide ces liens.
- Limitation de débit sur les invitations, la connexion, le mot de passe oublié et l'échange de jeton.
- Réponses identiques que le compte existe ou non.
- Photos stockées hors de la racine web, renommées, contrôlées sur leur type réel et leurs dimensions, servies après vérification
  des droits. Seuls les pixels sont repris (`ConvertPhoto`) : ni GPS, ni date, ni contenu caché. Le navigateur les réduit et les
  recompresse déjà avant l'envoi. 16 millions de pixels au plus : leur conversion demande
  jusqu'à 130 Mo, d'où la limite de 256 Mo de PHP (`uploads.ini`).
- Les fichiers d'un événement supprimé sont effacés par une tâche ; `CleanGallery` supprime chaque jour les fichiers orphelins.
- En-têtes CSP, `X-Content-Type-Options`, `Referrer-Policy`, `frame-ancestors 'none'`.
- Seules les URL `http(s)` sont acceptées pour les sites d'activités (pas de `javascript:`).
- Journal d'audit : connexions, rôles, liens, finances, exports, suppressions. Jamais de jeton ni de mot de passe.
- RGPD (module `Privacy`) : exports, suppression réelle, purge automatique après avertissement, page `/confidentialite` alimentée par la
  configuration réelle. Un export ne contient jamais de jeton ni de vote anonyme ; celui d'un participant ne dit rien de plus que son
  espace, sans les notes internes. Un test échoue si une table liée aux événements manque à l'export.

## 6. Règles financières

Tous les montants sont des **entiers en centimes**, dans la devise unique de l'événement.

### 6.1 Un seul modèle

Le **trésorier** est un participant désigné. Verser sa cotisation revient à lui transférer de l'argent ; une
dépense réglée par la cagnotte est une dépense payée par le trésorier. Un remboursement est aussi un transfert.

```text
solde = dépenses payées + transferts envoyés − transferts reçus − parts dues
```

Solde positif : on lui doit de l'argent. Négatif : il en doit. **La somme des soldes vaut toujours zéro**, et
un excédent de cagnotte est restitué par le même calcul.

*Exemple : Alice (trésorière), Bob et Chloé. Bob et Chloé versent 100 € à Alice, qui paie un gîte de 240 €
partagé en trois. Alice : 240 − 200 − 80 = −40. Bob et Chloé : 100 − 80 = +20 chacun. Alice rend 20 € à chacun.*

Règles des cotisations :

- le trésorier tient la cagnotte : sa propre cotisation est réputée versée, sans transfert ;
- une personne qui ne vient plus ne doit plus rien, mais ses versements restent comptés et lui sont donc rendus ;
- les versements partiels sont acceptés, et la clôture fige les cotisations ;
- avant la clôture, un participant voit ce qu'il lui reste à verser et sa part, mais pas son solde : une seule somme à payer.

### 6.2 Répartition

| Mode | Règle |
|---|---|
| `all` | À parts égales entre les confirmés, hors futur marié ; recalculée si la liste change. |
| `selected` | À parts égales entre les participants choisis. |
| `custom` | Montants saisis ; leur total doit égaler la dépense. |

Les centimes restants sont attribués un par un, dans un ordre stable propre à chaque dépense, afin de ne pas
toujours pénaliser la même personne. Clôturer les comptes fige les dépenses et toutes les parts ;
seuls les remboursements restent possibles. Si personne n'est confirmé, une dépense `all` reste à la charge de son payeur.
Une personne présente dans les comptes ne peut pas être supprimée.

Un participant ne voit que ses propres comptes. Le nom des personnes à rembourser n'apparaît qu'après la clôture, et le futur
marié ne reçoit aucun libellé de dépense.

### 6.3 Remboursements

`n` soldes non nuls se règlent en `n − k` transferts, où `k` est le nombre maximal de groupes dont la somme
est nulle. Les dettes égales à une créance sont réglées d'abord, ce qui préserve l'optimum. Jusqu'à 15 soldes
restants, `k` est calculé exactement ; au-delà, un algorithme glouton garantit au plus
`n − 1` transferts. L'API indique si le résultat est optimal. Les propositions sont calculées à la demande ;
seul un remboursement déclaré effectué est enregistré.

## 7. Docker

| Service | Production | Développement |
|---|---|---|
| `web` (`nginx` en développement) | Frontend compilé et relais PHP-FPM | Relais PHP-FPM, port 8081 |
| `app` | PHP-FPM, utilisateur non root | Idem, sources montées |
| `worker` | `queue:work` | Idem |
| `scheduler` | `schedule:work` (rappels, purges) | À la demande |
| `setup` | — | Au démarrage : dépendances, clé, migrations |
| `postgres` | Volume, réseau interne seulement | Idem |
| `vite` | — | HMR, port 5173, relaie `/api` et `/sanctum` |
| `mailpit` | — | Lecture des emails, port 8025 |

- `docker-compose.yml` (production) et `docker-compose.dev.yml` sont autonomes ; `docker-compose.prod.yml` est supprimé.
- Ports de développement liés à `127.0.0.1`.
- TLS assuré par un proxy inverse en amont ([DEPLOYMENT.md](DEPLOYMENT.md)). Nginx ne retient que la dernière adresse de
  `X-Forwarded-For` ; un visiteur ne peut donc pas falsifier la sienne.
- Secrets dans `.env`, jamais dans les images. En production, migrations par commande explicite, jamais au démarrage.
- `docker/Dockerfile` produit les images `dev`, `app` et `web`. En production, le code appartient à `root` et PHP ne peut
  écrire que dans `storage`.
- L'intégration continue déroule les parcours E2E sur les images de production, puis une sauvegarde et une restauration.

## 8. Tests

| Niveau | Outil | Cible |
|---|---|---|
| Unitaire | Pest | Répartition, soldes, remboursements, y compris sur données aléatoires |
| API | Pest | Endpoints, permissions, isolation ; sur PostgreSQL, pas SQLite |
| Frontend | Vitest | Composants, stores, client HTTP, formatage |
| E2E | Playwright | Les huit parcours du cahier des charges |

L'intégration continue (GitHub Actions) exécute ces suites en parallèle, avec Pint, Larastan, ESLint et `vue-tsc`.

## 9. Évolution vers d'autres événements

Le code emploie des termes neutres (`event`, `honoree`), et l'identité EVG reste dans les textes et le
graphisme. Aucun mécanisme de types d'événements n'est développé avant d'en avoir besoin.
