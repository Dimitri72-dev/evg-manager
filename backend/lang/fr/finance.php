<?php

declare(strict_types=1);

return [
    'closed' => 'Les comptes sont clos. Rouvrez-les pour les modifier.',
    'too_many' => 'Cet événement a trop d\'écritures. Supprimez-en avant d\'en ajouter.',
    'participant_in_accounts' => 'Cette personne figure dans les comptes et ne peut pas être supprimée. Indiquez plutôt qu\'elle ne vient pas.',
    'no_treasurer' => 'Désignez d\'abord le trésorier, qui reçoit les cotisations.',
    'treasurer_contribution' => 'Le trésorier tient la cagnotte : sa cotisation n\'est pas à enregistrer.',
    'receipt' => [
        'wrong_type' => 'Ce fichier n\'est ni une photo JPEG, PNG ou WebP, ni un PDF. Une photo HEIC (iPhone) doit d\'abord être convertie en JPEG.',
        'too_heavy' => 'Ce fichier dépasse 10 Mo.',
        'full' => 'Les justificatifs de cet événement occupent toute la place permise. Retirez-en avant d\'en ajouter.',
    ],
    'split' => [
        'no_participant' => 'Choisissez au moins une personne.',
        'duplicate' => 'Une personne est citée deux fois.',
        'invalid_amount' => 'Un montant n\'est pas valide.',
        'total_mismatch' => 'Le total des parts doit être égal au montant de la dépense.',
    ],
];
