<?php

declare(strict_types=1);

return [
    'honoree_exists' => 'Un futur marié est déjà désigné pour cet événement.',
    'honoree_is_organizer' => 'Un organisateur voit tout : il ne peut pas être le futur marié.',
    'confirm_honoree' => 'Confirmez que vous voulez donner un accès au futur marié.',
    'organizer_required' => 'La fiche d\'un organisateur ne peut pas être supprimée.',
    'invalid_link' => 'Ce lien n\'est plus valable. Demandez-en un nouveau à l\'organisateur.',
    'cannot_invite' => 'Un participant de la liste ne peut pas être invité par email. Rechargez la page et vérifiez les adresses.',
    'too_many_invitations' => 'La limite d\'invitations par jour est atteinte. Réessayez demain ou transmettez un lien privé.',

    'join' => [
        'too_many_links' => 'Vous avez déjà cinq liens de groupe actifs. Révoquez-en un avant d\'en créer un autre.',
        'cannot_approve' => 'Cette adresse est celle d\'un organisateur ou du futur marié : la demande ne peut pas être acceptée.',
    ],

    'reminder' => [
        'rsvp' => [
            'subject' => 'Tu viens ? :event',
            'intro' => 'Tu n\'as pas encore répondu à l\'invitation « :event », le :date. Dis-nous si tu viens.',
            'action' => 'Répondre',
        ],
        'event' => [
            'subject' => 'C\'est bientôt : :event',
            'intro' => '« :event » commence le :date. Retrouve le programme et les infos pratiques dans ton espace.',
            'action' => 'Ouvrir mon espace',
        ],
        'usual_link' => 'Pour ouvrir ton espace, utilise le lien privé que l\'organisateur t\'a transmis.',
        'unsubscribe' => '[Ne plus recevoir de rappels pour cet événement](:url)',
    ],

    'mail' => [
        'subject' => 'Invitation : :event',
        'greeting' => 'Salut :name !',
        'intro' => ':organizer t\'invite à « :event ». Dis-nous si tu viens, sans créer de compte.',
        'action' => 'Voir l\'invitation et répondre',
        'personal' => 'Ce lien est personnel : ne le transfère pas.',
        'ignore' => 'Si cette invitation ne te concerne pas, ignore cet email.',
        'salutation' => 'À bientôt !',
    ],
];
