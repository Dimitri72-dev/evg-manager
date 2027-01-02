# Modèle de données

> Statut : **validé le 31/12/2026**.

## 1. Conventions

- PostgreSQL 18 ; noms de tables et de colonnes en anglais, `snake_case`.
- Clés primaires `uuid` (v7) : non devinables en pratique dans les URL, et ordonnées dans le temps.
  Elles ne remplacent jamais un contrôle d'accès.
- Montants : `bigint` en centimes, suffixe `_cents`, avec contrainte `CHECK`.
- Dates : `timestamptz` en UTC ; affichage dans le fuseau de l'événement.
- Énumérations : `varchar` + `CHECK`, associées à une enum PHP (plus simple à faire évoluer qu'un type `ENUM`).
- `created_at` et `updated_at` partout, non répétés ci-dessous. Pas de suppression logique : supprimer efface réellement.

### Isolation par clés composites

Toute table d'un événement porte `event_id` et une contrainte `UNIQUE (event_id, id)`. Les références internes
incluent l'événement :

```sql
FOREIGN KEY (event_id, paid_by_id) REFERENCES participants (event_id, id)
```

La base refuse donc qu'une dépense de l'événement A soit payée par un participant de l'événement B.

## 2. Vue d'ensemble

```mermaid
erDiagram
    users ||--o{ event_members : "organise"
    events ||--o{ member_invitations : ""
    users |o--o{ participants : "compte facultatif"
    events ||--|{ event_members : ""
    events ||--o{ participants : ""
    events ||--o{ join_links : ""
    participants ||--o{ access_tokens : "liens prives"
    events ||--o{ budget_lines : ""
    events ||--o{ expenses : ""
    participants ||--o{ expenses : "paie"
    expenses ||--|{ expense_shares : ""
    participants ||--o{ expense_shares : "doit"
    participants ||--o{ transfers : "envoie ou recoit"
    events ||--o{ activities : ""
    events ||--o{ schedule_items : ""
    activities |o--o{ schedule_items : "planifiee"
    events ||--o{ tasks : ""
    events ||--o{ polls : ""
    events ||--o{ accommodations : ""
    events ||--o{ trips : ""
    events ||--o{ photos : ""
```

## 3. Socle (phase 2)

**users** : `name`, `email` (unique, `CHECK` en minuscules), `email_verified_at`, `password`, `is_admin`,
`disabled_at` (compte désactivé). `locale` arrivera avec une seconde langue.

**events**

| Colonne | Type | Notes |
|---|---|---|
| `name`, `description` | varchar, text | |
| `starts_at`, `ends_at` | timestamptz, null | Null tant que la date n'est pas fixée ; fin ≥ début |
| `timezone`, `currency` | varchar, char(3) | `Europe/Paris`, `EUR` ; devise figée dès le premier montant |
| `location` | varchar, null | |
| `practical_info` | text, null | Visible des participants |
| `treasurer_id` | FK participant, null | Reçoit les cotisations (phase 4) |
| `accounts_closed_at` | timestamptz, null | Fige les parts et bloque les écritures (phase 4) |
| `reminders_enabled` | boolean | Rappels par email ; faux par défaut |
| `retention_until` | timestamptz, null | Prolongation demandée par l'organisateur |
| `purge_notified_at` | timestamptz, null | Avertissement envoyé ; sans lui, aucune purge |

**event_members** : `event_id`, `user_id`, `role` (`owner`, `co_organizer`), `permissions` (jsonb, vide pour l'`owner`).
Unique `(event_id, user_id)` ; index unique partiel garantissant un seul `owner` par événement.

**member_invitations** : `event_id`, `email`, `permissions` (jsonb), `status` (`sending`, `sent`, `failed`), `expires_at`.
Unique `(event_id, email)` ; purge quotidienne des invitations expirées.

**audit_logs** : `user_id` (null), `event_id` (null), `action`, `subject_type`,
`subject_id`, `metadata` (jsonb, sans donnée sensible), `ip`. Ajout seul, purge
quotidienne après `AUDIT_RETENTION_DAYS` (365 jours). Le participant concerné par un lien
figure dans `metadata`.

S'y ajoutent les tables standard de Laravel (sessions, jobs, cache, réinitialisation de mot de passe).

## 4. Participants (phase 3)

**participants**

| Colonne | Type | Notes |
|---|---|---|
| `user_id` | FK, null | Un participant n'a pas forcément de compte |
| `display_name` | varchar | |
| `email`, `phone` | varchar, null | Visibles des organisateurs seulement |
| `status` | varchar | `invited`, `pending`, `confirmed`, `declined` |
| `responded_at` | timestamptz, null | |
| `accepts_reminders` | boolean | Choix du participant ; l'organisateur ne peut pas le changer |
| `rsvp_reminders_count`, `last_reminder_at`, `event_reminded_for` | | Fréquence des rappels |
| `is_honoree` | boolean | Futur marié ; index unique partiel : un par événement |
| `invitation_status` | varchar, null | Dernière invitation par email : `sending`, `sent`, `failed` ; remis à null si l'organisateur change l'adresse |
| `invitation_sent_at` | timestamptz, null | |
| `guest_notes` | text, null | Saisi par le participant (allergies, contraintes...) |
| `internal_notes` | text, null | **Organisateurs uniquement** |
| `contribution_due_cents` | bigint, défaut 0 | Cotisation attendue (phase 4) |

- L'organisateur principal reçoit une fiche participant à la création de l'événement.
- Un participant lié à une écriture financière ne peut pas être supprimé (`RESTRICT`) : il passe en `declined`
  ou est anonymisé, afin de préserver les comptes.

**access_tokens** : `event_id`, `participant_id`, `token_hash` (SHA-256, unique), `expires_at`, `revoked_at`, `last_used_at`.

**join_links** : `event_id`, `token_hash`, `expires_at`, `revoked_at`, `uses_count` (100 demandes au plus par lien).

**join_requests** : `event_id`, `display_name`, `email` (minuscules, unique par événement). Seules les demandes en attente sont
conservées : effacées une fois traitées, ou après 90 jours.

**date_options** : `event_id`, `starts_on`, `ends_on`.
**date_answers** : `event_id`, `date_option_id`, `participant_id`, `answer` (`yes`, `no`, `maybe`) ; unique par option et participant.
Meilleure date : le plus de « oui », puis de « peut-être », hors participants absents et dates refusées par le futur marié.

## 5. Activités et planning (phase 3)

**activities** : `name`, `description`, `duration_minutes`, `address`, `price_per_person_cents`,
`price_total_cents`, `min_participants`, `max_participants`, `contact`, `website`, `booking_status` (`idea`, `to_book`, `booked`, `cancelled`),
`booking_notes`, `position`, `visibility`.

**schedule_items** : `activity_id` (null), `title`, `starts_at`, `ends_at`, `travel_minutes` (trajet avant l'étape),
`address`, `notes`, `visibility`.

`visibility` vaut `organizers`, `participants` (tous sauf le futur marié, par défaut) ou `everyone`. La plus
restrictive des visibilités de l'étape et de son activité s'applique. Les étapes d'une activité annulée sont masquées aux
participants. Une activité présente au planning ne peut pas être supprimée. `activities`, `schedule_items`, `accommodations` et `trips`
(point de rendez-vous) ont un repère facultatif : `latitude` et `longitude`, toutes deux renseignées ou toutes deux vides.

## 6. Finances (phase 4)

**budget_lines** : `event_id`, `category`, `amount_cents` ; unique `(event_id, category)`. Le budget global est leur somme.

Catégories : `accommodation`, `activities`, `restaurants`, `drinks`, `transport`, `groceries`, `gifts`, `other`.

**expenses** : `label`, `category`, `amount_cents` (> 0), `spent_on`, `paid_by_id`, `split_mode` (`all`, `selected`,
`custom`), `description`, `created_by_user_id`, `receipt` (nom du fichier
justificatif, rangé avec les photos dans `<événement>/receipts/`).

**expense_shares** : `event_id`, `expense_id`, `participant_id`, `amount_cents` (≥ 0) ; unique `(expense_id, participant_id)`.
La somme des parts égale le montant de la dépense : règle garantie par l'Action, en transaction, et par les tests.
En mode `all`, aucune part n'est enregistrée tant que les comptes sont ouverts : elles sont calculées à la lecture, puis
écrites à la clôture et effacées à la réouverture.

**events** reçoit `treasurer_id` (participant, null) et `accounts_closed_at`.

**transfers** : `from_participant_id`, `to_participant_id`, `amount_cents` (> 0), `kind` (`contribution`,
`reimbursement`), `paid_on`, `note`. `CHECK` : émetteur différent du destinataire.

Les soldes, restes à payer et remboursements proposés sont **toujours calculés, jamais stockés**.
Les règles sont décrites dans [ARCHITECTURE.md § 6](ARCHITECTURE.md#6-règles-financières).

## 7. Collaboration (phase 5)

**tasks** : `title`, `description`, `assignee_id` (membre, null), `due_on`, `status` (`todo`, `in_progress`, `done`),
`priority` (`low`, `normal`, `high`). Le départ d'un organisateur vide `assignee_id`.

**polls** : `question`, `is_multiple`, `is_anonymous`, `closes_at`, `visibility`, `final_voters_count`.
**poll_options** : `poll_id`, `label`, `position`, `final_votes_count`. **poll_votes** : `poll_id`, `poll_option_id`, `participant_id` ;
unique `(poll_option_id, participant_id)`, sans date. Un sondage n'est plus modifiable après le premier vote. À la clôture d'un
sondage anonyme, les totaux sont figés dans les colonnes `final_*` et ses votes sont effacés.

**accommodations** : `name`, `address`, `description`, `price_cents`, `check_in_at`, `check_out_at`, `capacity`,
`owner_contact`, `booking_notes`, `access_info`, `visibility`.
**rooms** : `accommodation_id`, `name`, `beds`. **room_assignments** : `accommodation_id`, `room_id`, `participant_id` ;
unique `(accommodation_id, participant_id)`. Couchages contrôlés sous le verrou du logement. `access_info` n'est servie qu'aux
participants confirmés ; prix, propriétaire et réservation, qu'aux organisateurs.

**trips** : un véhicule sur un trajet : `label`, `driver_id` (null), `seats` (hors conducteur), `departure_address`,
`arrival_address`, `meeting_point`, `departs_at`, `visibility`.
**trip_passengers** : `trip_id`, `participant_id`. Places contrôlées sous le verrou du trajet, pour éviter la surréservation
simultanée. Les passagers s'ajoutent et se retirent un par un : enregistrer la fiche n'écrase aucune inscription.

## 8. Espace participant (phase 6)

**contacts** : `name`, `role`, `phone`, `email` (l'un des deux au moins), `visibility`.

**photos** : `participant_id` (auteur ; null si sa fiche est supprimée), `width`, `height`, `visibility` (`participants` ou `everyone`).
Fichiers : `<event_id>/<id>-full.jpg` (2048 px) et `<id>-thumb.jpg` (480 px), toujours en JPEG.

## 9. Suppression

- **Événement** : cascade sur toutes ses données, puis suppression des fichiers par une tâche asynchrone.
- **Purge** (`PurgeExpiredData`, chaque jour) : `EVENT_RETENTION_DAYS` après la fin de l'événement (ou sa dernière modification s'il n'a pas
  de date), et au moins 30 jours après l'email d'avertissement. Les comptes jamais activés sont effacés après 30 jours.
- **Compte** : refusée tant qu'il est `owner` d'un événement (transférer ou supprimer d'abord) ; ses fiches participant sont détachées.
- **Journal d'audit** : référence d'événement mise à null, purge selon la durée de conservation.
