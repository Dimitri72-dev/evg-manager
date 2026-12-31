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
