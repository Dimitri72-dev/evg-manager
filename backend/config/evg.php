<?php

declare(strict_types=1);

return [

    /*
    | Duree de conservation du journal d'audit, en jours.
    */
    'audit_retention_days' => (int) env('AUDIT_RETENTION_DAYS', 365),

    /*
    | Duree de validite des liens prives des participants, en jours.
    */
    'access_link_days' => (int) env('ACCESS_LINK_DAYS', 365),

];
