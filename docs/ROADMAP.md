# Roadmap et backlog

> Statut : **validé le 31/12/2026**.
> Avancement : épic 1 terminé (environnement Docker rootless et CI validés le 31/12/2026). Épic 2 terminé. Épic 3 : tout
> le périmètre du MVP est écrit (3.1 à 3.6). Épic 4 : tout le périmètre du MVP est écrit
> (4.1 à 4.5). Épic 7 avancé : production, sauvegarde et restauration écrites (7.1, 7.2) ; reste l'essai sur un VPS vierge.
> Lien de groupe et disponibilités (3.7, 3.8) écrits ; vue calendrier, carte et exports ICS et PDF (3.9) écrits. Épic 5 (5.1 à 5.5) écrit. Épic 6 commencé : espace participant, rappels email et galerie (6.1 à 6.3) écrits.

## 1. Périmètre du MVP

Le MVP permet de dérouler de bout en bout les huit parcours du cahier des charges : créer un compte et un événement,
inviter, confirmer sa présence, ajouter une activité, saisir une dépense, calculer les remboursements, consulter le planning.

| Inclus (version 0.1) | Reporté |
|---|---|
| Comptes, événements, isolation, tableau de bord | Co-organisateurs et permissions fines (0.2) |
| Participants, liens privés, invitations par email | Lien de groupe, disponibilités (0.2) |
| Page participant : infos, programme, présence, finances | Tâches, sondages, hébergement, transport (0.2) |
| Activités et planning chronologique | Vue calendrier déplaçable, exports PDF et ICS, carte (0.2) |
| Budget, cotisations, dépenses, remboursements | Graphiques, justificatifs (0.2) |
| Visibilité « sauf le futur marié » | Rappels email, galerie (0.3) |
| Suppression d'un événement et d'un compte | Export RGPD, purge automatique (0.3) ; PWA (après 1.0) |

## 2. Définition de « terminé »

Implémentation complète, tests verts, permissions testées (dont non-membre et participant), interface utilisable au
clavier et à 360 px de large, documentation à jour.

## 3. Backlog

**[MVP]** signale ce qui entre dans la version 0.1.

### Épic 1 — Initialisation (phase 1) [MVP]

| Fonctionnalité | Tâches techniques | Critères d'acceptation |
|---|---|---|
| 1.1 Environnement Docker | Images PHP et Nginx, `docker-compose.dev.yml`, `.env.example` | Une commande démarre l'ensemble sur un poste vierge ; aucun conflit avec les ports 80, 443 et 3306 |
| 1.2 Socle Laravel | Laravel 13, Sanctum, structure modulaire, `GET /api/v1/health` | L'endpoint contrôle la base ; un test Pest le couvre |
| 1.3 Socle Vue | Vite, TypeScript strict, Tailwind, routeur, Pinia, i18n, client HTTP | La page d'accueil affiche l'état de l'API ; un test Vitest passe |
| 1.4 Qualité | Pint, Larastan, ESLint, GitHub Actions, un test Playwright | L'intégration continue échoue sur une erreur de style, de type ou de test |

### Épic 2 — Comptes et événements (phase 2) [MVP]

| Fonctionnalité | Tâches techniques | Critères d'acceptation |
|---|---|---|
| 2.1 Authentification | Inscription, connexion, déconnexion, mot de passe oublié, limitation de débit | Les réponses ne révèlent pas si un compte existe ; blocage après échecs répétés |
| 2.2 Événements | CRUD, `event_members`, création de la fiche participant de l'organisateur | Un utilisateur gère plusieurs événements ; suppression après confirmation du nom |
| 2.3 Isolation | Middleware, liaisons imbriquées, clés composites | Le test parcourant toutes les routes renvoie 404 pour un non-membre |
| 2.4 Administration | Liste et désactivation des comptes, commande de création du premier admin | Un admin n'accède pas au contenu des événements |
| 2.5 Tableau de bord | Agrégats, compte à rebours, mise en page mobile | Un événement sans date ni participant s'affiche correctement |
| 2.6 Journal d'audit | Table, service d'écriture | Aucun secret enregistré |

### Épic 3 — Organisation (phase 3)

| Fonctionnalité | Tâches techniques | Critères d'acceptation |
|---|---|---|
| 3.1 Participants [MVP] | CRUD, statuts, notes internes, futur marié | Les notes internes sont absentes de toute réponse destinée à un participant |
| 3.2 Liens privés [MVP] | Jetons hachés, session participant, révocation | Un lien révoqué coupe aussi les sessions ouvertes, dès la requête suivante |
| 3.3 Invitations [MVP] | Email en file d'attente, copie du lien | Un échec d'envoi est visible de l'organisateur |
| 3.4 Page participant [MVP] | Infos, programme, présence | Réponse possible en deux gestes sur smartphone, sans compte |
| 3.5 Activités [MVP] | CRUD, statut de réservation, visibilité, classement | Le futur marié ne reçoit aucune donnée d'une surprise |
| 3.6 Planning [MVP] | Créneaux, liste par jour, temps de trajet | Horaires justes dans le fuseau de l'événement, y compris après minuit |
| 3.7 Lien de groupe | Demandes, validation | N'expose aucun participant |
| 3.8 Disponibilités | Dates candidates, réponses, synthèse | La meilleure date est mise en évidence |
| 3.9 Calendrier et exports | FullCalendar, carte Leaflet, ICS, PDF | L'export ICS s'importe dans un agenda courant ; les surprises restent masquées |

### Épic 4 — Finances (phase 4)

| Fonctionnalité | Tâches techniques | Critères d'acceptation |
|---|---|---|
| 4.1 Calcul [MVP] | `ExpenseSplitter`, `SettlementCalculator`, sans base de données | Sur données aléatoires : parts = dépense, somme des soldes = 0, remboursements appliqués = tous les soldes à 0 |
| 4.2 Budget [MVP] | Prévision par catégorie, dépensé, reste, par personne | Un dépassement est signalé |
| 4.3 Cotisations [MVP] | Trésorier, montants attendus, versements | La liste des retardataires est exacte ; versements partiels acceptés |
| 4.4 Dépenses [MVP] | CRUD, trois modes de répartition | Une répartition incohérente est refusée avec un message clair |
| 4.5 Remboursements [MVP] | Soldes, propositions, déclaration, clôture | L'exemple à 10 participants du cahier des charges passe en E2E |
| 4.6 Compléments | Justificatifs, graphiques | Un justificatif est inaccessible hors de l'événement |

### Épic 5 — Collaboration (phase 5)

| Fonctionnalité | Critères d'acceptation |
|---|---|
| 5.1 Co-organisateurs | Permissions par module ; seul l'`owner` gère les membres |
| 5.2 Tâches | Échéances proches et retards visibles sur le tableau de bord |
| 5.3 Sondages | Vote modifiable jusqu'à la clôture ; un vote anonyme n'est lisible par aucun utilisateur |
| 5.4 Hébergement | Impossible de dépasser les couchages d'une chambre |
| 5.5 Transport | Impossible de dépasser les places, même avec deux inscriptions simultanées |

### Épic 6 — Expérience participants (phase 6)

| Fonctionnalité | Critères d'acceptation |
|---|---|
| 6.1 Espace enrichi | Hébergement, transport, sondages et contacts accessibles sur mobile |
| 6.2 Rappels email | Fréquence limitée, désinscription possible |
| 6.3 Galerie | Métadonnées GPS supprimées ; quotas appliqués ; HEIC converti ou refusé clairement |
| 6.4 RGPD | Export complet, purge automatique, page de confidentialité |

### Épic 7 — Publication (phase 7)

| Fonctionnalité | Critères d'acceptation |
|---|---|
| 7.1 Production | `docker-compose.yml`, health checks, installation testée sur un VPS vierge |
| 7.2 Exploitation | Sauvegarde **et restauration** testées, procédure de mise à jour |
| 7.3 Publication | Images Docker, OpenAPI, lien vers le code source dans l'interface (AGPL, article 13) |

La configuration de production (7.1) gagne à être avancée à la fin du MVP si l'application doit servir réellement.

## 4. Ordre proposé

1.1 → 1.4, puis 2.1 → 2.6, 3.1 → 3.6 et 4.1 → 4.5. Chaque fonctionnalité fait l'objet d'une branche et d'une relecture.
