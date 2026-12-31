<?php

declare(strict_types=1);

return [
    'array' => 'Ce champ doit être une liste.',
    'boolean' => 'Ce champ doit être vrai ou faux.',
    'current_password' => 'Le mot de passe est incorrect.',
    'date' => 'Cette date n\'est pas valide.',
    'email' => 'Cette adresse email n\'est pas valide.',
    'enum' => 'Cette valeur n\'est pas autorisée.',
    'in' => 'Cette valeur n\'est pas autorisée.',
    'integer' => 'Ce champ doit être un nombre entier.',
    'max' => [
        'array' => 'Cette liste ne peut pas dépasser :max éléments.',
        'file' => 'Ce fichier ne peut pas dépasser :max Ko.',
        'numeric' => 'Cette valeur ne peut pas dépasser :max.',
        'string' => 'Ce texte ne peut pas dépasser :max caractères.',
    ],
    'min' => [
        'array' => 'Cette liste doit contenir au moins :min éléments.',
        'file' => 'Ce fichier doit peser au moins :min Ko.',
        'numeric' => 'Cette valeur doit être au moins :min.',
        'string' => 'Ce texte doit contenir au moins :min caractères.',
    ],
    'required' => 'Ce champ est obligatoire.',
    'required_with' => 'Ce champ est obligatoire.',
    'string' => 'Ce champ doit être un texte.',
    'url' => 'Cette adresse web n\'est pas valide.',
    'uuid' => 'Cet identifiant n\'est pas valide.',
];
