<?php

declare(strict_types=1);

return [

    /*
    | Conservation d'un evenement apres sa fin, en jours. Zero : aucune suppression automatique.
    */
    'event_retention_days' => (int) env('EVENT_RETENTION_DAYS', 365),

    /*
    | Responsable des donnees et adresse de contact, affiches sur la page publique de confidentialite.
    */
    'privacy_controller' => env('PRIVACY_CONTROLLER'),
    'privacy_contact' => env('PRIVACY_CONTACT'),

    /*
    | Duree de conservation du journal d'audit, en jours.
    */
    'audit_retention_days' => (int) env('AUDIT_RETENTION_DAYS', 365),

    /*
    | Duree de validite des liens prives des participants, en jours.
    */
    'access_link_days' => (int) env('ACCESS_LINK_DAYS', 365),

    /*
    | Duree de validite des liens de groupe, en jours.
    */
    'join_link_days' => (int) env('JOIN_LINK_DAYS', 30),

    /*
    | Invitations par email permises par jour, pour un organisateur puis pour une meme adresse.
    */
    'invitations_per_day' => (int) env('INVITATIONS_PER_DAY', 200),
    'invitations_per_recipient_per_day' => (int) env('INVITATIONS_PER_RECIPIENT_PER_DAY', 5),

    /*
    | Photos permises par evenement, puis par personne. Une photo occupe environ 0,5 a 1 Mo, et 3 Mo au plus.
    */
    'gallery_max_photos' => (int) env('GALLERY_MAX_PHOTOS', 500),
    'gallery_max_photos_per_person' => (int) env('GALLERY_MAX_PHOTOS_PER_PERSON', 100),

    /*
    | Place permise pour les justificatifs de depenses d'un evenement, en Mo.
    */
    'receipts_max_mb' => (int) env('RECEIPTS_MAX_MB', 200),

];
