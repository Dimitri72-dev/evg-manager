# API REST

> Statut : **validé le 31/12/2026**.
> La référence détaillée (champs, types, réponses) est [openapi.json](../backend/openapi.json), générée depuis le code par
> `composer openapi` et lisible dans tout outil OpenAPI. Ce document décrit les conventions et les règles.

## 1. Conventions

- Préfixe `/api/v1`, JSON uniquement, clés en `snake_case`.
- Montants en centimes entiers (`amount_cents`).
- Dates **renvoyées** en UTC (`2027-06-12T07:00:00Z`), mais **reçues** à l'heure locale de l'événement (`2027-06-12T09:00`),
  comme l'organisateur les saisit : le serveur seul fait la conversion.
- Ressource unique ou liste sous `data` ; pagination Laravel (`links`, `meta`).
- Liste : `?page=2&per_page=25&sort=-spent_on&filter[category]=drinks`. Tris et filtres sur liste blanche, `per_page` ≤ 100.
- Les ressources exposent `can` (`{"update": true}`) pour piloter l'interface.
- Requêtes modifiantes : en-tête `X-XSRF-TOKEN`, cookie obtenu par `GET /sanctum/csrf-cookie`.

| Code | Sens |
|---|---|
| 401 | Non connecté, ou lien révoqué ou expiré |
| 403 | Membre de l'événement, mais permission absente ; ou connexion depuis une origine non autorisée |
| 404 | Inexistant, **ou événement dont on n'est pas membre** |
| 409 | État incompatible (comptes clôturés, véhicule complet) |
| 422 | Validation : `{"message": "...", "errors": {"champ": ["..."]}}` |
| 429 | Trop de tentatives |

## 2. Compte et état du serveur

```text
GET    /health                        200, ou 503 si la base est indisponible
POST   /auth/register                 {name, email} -> 202, envoie un lien
POST   /auth/forgot-password          {email} -> 202, envoie un lien
POST   /auth/reset-password           {email, token, password} -> compte, ouvre la session
POST   /auth/login                    {email, password, remember} -> compte
POST   /auth/logout                   204
GET    /auth/me                       compte connecte
PATCH  /users/me                      {name} et/ou {password, current_password}
DELETE /users/me                      {password} -> 204
```

`/auth/register` et `/auth/forgot-password` répondent à l'identique que l'adresse soit connue ou non. Un compte se présente
ainsi : `{"data": {"id": "…", "name": "Alice", "email": "alice@example.com"}}`. Mot de passe : 12 à 72 caractères.

Un compte porte aussi `is_admin`. Administration, réservée aux administrateurs (403 sinon) :

```text
GET    /admin/users?search=&page=     comptes, sans aucune donnee d'evenement
PATCH  /admin/users/{user}            {disabled: true|false} ; 409 sur son propre compte
```

Invitations à co-organiser, reçues par l'utilisateur connecté : `GET /member-invitations`,
`POST /member-invitations/{id}/accept`, `DELETE /member-invitations/{id}`.

`GET /users/me/export` : ses données personnelles, en JSON. `GET /privacy` (public) : responsable, contact et durées de conservation.

## 3. Organisateurs

Chemins relatifs à `/events/{event}`. « CRUD » : `GET` liste, `POST`, puis `GET`, `PATCH`, `DELETE` sur `/{id}`.

| Phase | Chemin | Opérations |
|---|---|---|
| 2 | `/events` | CRUD (liste : mes événements) |
| 2 | `/dashboard` | `GET` |
| 5 | `/members` | `GET` (organisateurs et invitations en attente), `PATCH /{id}` `{permissions}`, `DELETE /{id}` ; organisateur principal seulement |
| 5 | `/member-invitations` | `POST` `{email, permissions}` (réponse identique que l'adresse ait un compte ou non), `DELETE /{id}` ; organisateur principal seulement |
| 5 | `/membership` | `DELETE` : quitter l'organisation |
| 3 | `/participants` | CRUD |
| 3 | `/participants/{p}/access-tokens` | `GET`, `POST` (lien affiché une seule fois ; `confirm_honoree: true` exigé pour le futur marié), `DELETE /{id}` |
| 3 | `/invitations` | `POST` `{participant_ids}` : met les emails en file d'attente (202) ; le résultat se lit dans `invitation_status` de chaque participant |
| 3 | `/date-options` | `GET` (réponses par date, meilleure date, réponses attendues), `POST` `{starts_on, ends_on}`, `DELETE /{id}` ; `PUT /{id}/answer` `{answer: yes\|maybe\|no}`, ouvert à tous les organisateurs |
| 3 | `/join-links` | `GET`, `POST` (adresse renvoyée une seule fois), `DELETE /{id}` |
| 3 | `/join-requests` | `GET`, `POST /{id}/approve` (envoie le lien privé par email), `DELETE /{id}` (refus) ; permission `participants`, lecture comprise |
| 3 | `/activities` | `GET`, `POST`, `PUT /{id}` (fiche complète), `DELETE /{id}` (409 si au planning), `PUT /order` `{ids}` |
| 3 | `/planning` | `GET`, `POST`, `PUT /{id}` (étape complète), `DELETE /{id}` ; `GET /export?format=ics\|pdf&audience=organizers\|participants\|everyone` (public obligatoire, 30 par minute) |
| 3 | `/map` | `GET` : lieux repérés des activités, étapes, logements et trajets |
| 4 | `/budget` | `GET` (prévu et dépensé par catégorie, montant par personne), `PUT` `{lines: [{category, amount_cents}]}` : remplace tout |
| 4 | `/contributions` | `GET` (attendu, versé, reste), `PUT` `{dues: [{participant_id, amount_cents}]}`, `POST` `{participant_id, amount_cents, paid_on}` : versement au trésorier ; 409 si les comptes sont clos |
| 4 | `/expenses` | `GET`, `POST`, `PUT /{id}`, `DELETE /{id}` ; 409 si les comptes sont clos |
| 4 | `/expenses/{id}/receipt` | `GET` (image affichée, PDF téléchargé), `POST` fichier `receipt` (JPEG, PNG, WebP ou PDF, 10 Mo ; remplace le précédent), `DELETE` ; organisateurs seulement ; 409 si les comptes sont clos ou la place épuisée |
| 4 | `/transfers` | `POST` (remboursement déjà effectué), `DELETE /{id}` ; permis après la clôture, sauf pour une cotisation |
| 4 | `/settlement` | `GET` : soldes, remboursements proposés et déclarés, trésorier, date de clôture |
| 4 | `/accounts/treasurer` | `PUT` `{participant_id}` |
| 4 | `/accounts/close`, `/accounts/reopen` | `POST` |
| 5 | `/tasks` | `GET` (tâches triées avec leur urgence, et responsables possibles), `POST`, `PUT /{id}` (tâche complète), `PATCH /{id}/status`, `DELETE /{id}` ; ouvert à tous les organisateurs |
| 5 | `/polls` | `GET` (totaux ; votants si le vote est nominatif), `POST`, `PUT /{id}` (409 dès le premier vote), `PUT /{id}/deadline` `{closes_at}`, `POST /{id}/close`, `DELETE /{id}` ; `PUT /{id}/vote` `{option_ids}`, ouvert à tous les organisateurs |
| 5 | `/accommodations` | `GET` (logements, chambres, participants à loger), `POST`, `PUT /{id}`, `DELETE /{id}` |
| 5 | `/accommodations/{id}/rooms` | `POST`, `PUT /{room}` `{name, beds, participant_ids}` (chambre complète), `DELETE /{room}` ; 422 si les couchages sont dépassés |
| 5 | `/trips` | `GET` (trajets, participants à transporter), `POST`, `PUT /{id}` (sans toucher aux passagers), `DELETE /{id}` |
| 5 | `/trips/{id}/passengers/{participant}` | `PUT`, `DELETE` ; 409 si le véhicule est plein |
| 6 | `/contacts` | `GET`, `POST`, `PUT /{id}`, `DELETE /{id}` ; téléphone ou email obligatoire ; permission `details` |
| 6 | `/reminders` | `PUT` `{enabled}` ; permission `participants`. L'état se lit dans `reminders_enabled` de l'événement |
| 6 | `/gallery` | `GET`, `POST` (formulaire : `photo`, `show_honoree`), `GET /{id}/{full\|thumb}`, `PUT /{id}` `{show_honoree}`, `DELETE /{id}` ; chacun gère ses photos, la permission `details` les gère toutes |
| 6 | `/gallery/visibility` | `PUT` `{show_honoree}` : toutes les photos ; permission `details` |
| 6 | `/export` | `GET` : archive ZIP de toutes les données et des photos ; organisateur principal seulement |
| 6 | `/retention` | `PUT` : repousse la suppression automatique ; organisateur principal seulement. Échéance dans `retained_until` |

Exemple, `GET /events/{event}/settlement` :

```json
{
  "data": {
    "closed_at": null,
    "treasurer_id": "…a",
    "spent_cents": 24000,
    "participants": [
      { "id": "…a", "display_name": "Alice", "status": "confirmed", "is_honoree": false, "paid_cents": 24000, "share_cents": 8000, "sent_cents": 0, "received_cents": 20000, "balance_cents": -4000 }
    ],
    "payments": [
      { "from_participant_id": "…a", "to_participant_id": "…b", "amount_cents": 2000 },
      { "from_participant_id": "…a", "to_participant_id": "…c", "amount_cents": 2000 }
    ],
    "transfers": [
      { "id": "…", "from_participant_id": "…b", "to_participant_id": "…a", "amount_cents": 10000, "kind": "contribution", "paid_on": "2027-05-01", "note": null }
    ],
    "is_optimal": true
  }
}
```

Tableau de bord, `GET /events/{event}/dashboard` (`days` : jours restants dans le calendrier du lieu) :

```json
{
  "data": {
    "countdown": { "state": "upcoming", "days": 42 },
    "participants": { "total": 6, "invited": 2, "pending": 0, "confirmed": 3, "declined": 1 },
    "finances": { "planned_cents": 70000, "spent_cents": 12000, "contributions_due_cents": 70000, "contributions_paid_cents": 20000 },
    "join_requests": 1,
    "tasks": { "total": 8, "open": 3, "overdue": 1, "urgent": [{ "id": "…", "title": "Louer un van", "due_on": "2027-05-01", "urgency": "overdue" }] },
    "checklist": [{ "key": "date", "done": true }, { "key": "location", "done": false }]
  }
}
```

`state` vaut `undated`, `upcoming`, `ongoing` ou `past`. `tasks.urgent` contient au plus 5 tâches en retard (`overdue`) ou à échéance sous 7
jours (`soon`), dans le calendrier du lieu.

Événement, `POST /events` et `PATCH /events/{event}` :

```json
{ "name": "EVG de Bob", "location": "Annecy", "timezone": "Europe/Paris", "starts_at": "2027-06-12T09:00", "ends_at": "2027-06-13T18:00", "description": null, "practical_info": null }
```

`PATCH` ne modifie que les champs envoyés ; `starts_at` et `ends_at` vont toujours ensemble, et accompagnent tout changement de
`timezone`. La réponse ajoute `id`, `currency`, `role` et `can`. `DELETE /events/{event}` demande `{"name": "<nom exact>"}`.
Supprimer son compte renvoie 409 tant que l'on est organisateur principal d'un événement.

## 4. Participants

L'événement et le participant viennent de la session, **jamais de l'URL** : il n'y a aucun identifiant à falsifier.

```text
POST   /guest/session                 {token} -> espace, depose le cookie
GET    /guest/session                 espace : sa fiche et l'evenement
DELETE /guest/session                 oublie le participant sur cet appareil
GET    /guest/planning                etapes que ce participant peut voir
GET    /guest/map                     lieux reperes des elements que ce participant peut voir
GET    /guest/planning/export         ?format=ics|pdf : les memes etapes, en fichier
PUT    /guest/rsvp                    {status: confirmed|pending|declined}
PATCH  /guest/me                      {email, phone, guest_notes, accepts_reminders}
GET    /guest/date-options            dates candidates et ses reponses ; vide une fois la date fixee
PUT    /guest/date-options/{id}/answer {answer: yes|maybe|no}
GET    /guest/finances                sa cotisation, ses parts, son solde ; qui rembourser, une fois les comptes clos
GET    /guest/accommodations          logements visibles et sa chambre ; acces seulement s'il a confirme
GET    /guest/trips                   trajets visibles, places libres ; passagers nommes au seul conducteur
PUT    /guest/trips/{trip}/seat       prend une place (409 : complet, parti ou venue non confirmee) ; DELETE la libere
GET    /guest/contacts                contacts utiles qui lui sont destines
GET    /guest/polls                   sondages qui lui sont destines ; totaux apres son vote, jamais les votants
PUT    /guest/polls/{poll}/vote       {option_ids} : remplace son vote, liste vide pour le retirer
POST   /reminders/unsubscribe/{token} desinscription des rappels, sans cookie ni connexion
GET    /guest/export                  ses donnees personnelles, en JSON
GET    /guest/gallery                 photos visibles ; vide s'il ne vient pas. Auteurs jamais nommes
POST   /guest/gallery                 formulaire photo, show_honoree ; une fois l'evenement commence
GET    /guest/gallery/{id}/{full|thumb} image JPEG
DELETE /guest/gallery/{id}            une de ses photos
POST   /join/preview                  {token} -> nom de l'evenement seulement
POST   /join                          {token, display_name, email} : demande soumise a validation, toujours 202
```

Les routes sans phase indiquée existent. Pour le futur marié,
`location`, `description` et `practical_info` sont absents de la réponse.
