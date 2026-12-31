<?php

declare(strict_types=1);

return [
    'failed' => 'Adresse email ou mot de passe incorrect.',
    'throttled' => 'Trop de tentatives. Réessayez dans une minute.',
    'link_sent' => 'Si cette adresse est valide, un email vient de lui être envoyé.',
    'own_status' => 'Vous ne pouvez pas désactiver votre propre compte.',
    'invalid_link' => 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.',

    'mail' => [
        'greeting' => 'Bonjour :name,',
        'expiry' => 'Ce lien est valable :minutes minutes.',
        'salutation' => 'À bientôt !',
        'welcome' => [
            'subject' => 'Finalisez votre inscription',
            'intro' => 'Bienvenue sur EVG Manager ! Il ne reste plus qu\'à choisir votre mot de passe.',
            'action' => 'Choisir mon mot de passe',
            'ignore' => 'Si vous n\'avez pas demandé de compte, ignorez cet email.',
        ],
        'reset' => [
            'subject' => 'Réinitialisation de votre mot de passe',
            'intro' => 'Vous avez demandé à changer de mot de passe.',
            'action' => 'Changer mon mot de passe',
            'ignore' => 'Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet email : votre mot de passe reste inchangé.',
        ],
        'exists' => [
            'subject' => 'Vous avez déjà un compte',
            'intro' => 'Une inscription a été demandée avec votre adresse, mais vous avez déjà un compte.',
            'action' => 'Me connecter',
            'ignore' => 'Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet email.',
        ],
    ],
];
