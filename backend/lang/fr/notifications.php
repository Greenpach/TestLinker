<?php

return [
    'campaign' => [
        'approved' => ['subject' => 'Votre campagne « :title » est publiée', 'body' => 'La modération a validé votre campagne « :title ». Elle est maintenant visible dans le catalogue.'],
        'changes_requested' => ['subject' => 'Modifications demandées pour « :title »', 'body' => 'La modération demande des modifications avant de publier votre campagne « :title ». Elle est revenue en brouillon.'],
        'suspended' => ['subject' => 'Votre campagne « :title » est suspendue', 'body' => 'La modération a suspendu votre campagne « :title ». Elle n\'est plus visible et n\'accepte plus de candidatures.'],
        'reinstated' => ['subject' => 'Votre campagne « :title » est rétablie', 'body' => 'La modération a rétabli votre campagne « :title ».'],
        'status_changed' => ['subject' => 'Statut de « :title » modifié', 'body' => 'Le statut de votre campagne « :title » a changé.'],
        'reason' => 'Motif : :reason',
        'action' => 'Voir ma campagne',
    ],
    'candidacy' => [
        'selected' => ['subject' => 'Vous êtes sélectionné pour « :title »', 'body' => 'Le développeur vous a sélectionné pour tester « :title ». Il va vous ajouter dans sa console de test, puis vous transmettre le lien dans votre espace.'],
        'rejected' => ['subject' => 'Votre candidature à « :title »', 'body' => 'Le développeur n\'a pas retenu votre candidature à « :title ».'],
        'deselected' => ['subject' => 'Sélection annulée pour « :title »', 'body' => 'Le développeur a annulé votre sélection pour « :title ».'],
        'restored' => ['subject' => 'Candidature remise en liste d\'attente pour « :title »', 'body' => 'Le développeur est revenu sur son refus : votre candidature à « :title » est de nouveau en liste d\'attente, à sa place d\'origine.'],
        'waitlisted' => ['subject' => 'Liste d\'attente pour « :title »', 'body' => 'Toutes les places de « :title » sont prises : votre candidature est en liste d\'attente.'],
        'action' => 'Voir mes candidatures',
    ],
    'recruitment' => [
        'spot_freed' => ['subject' => 'Une place s\'est libérée dans « :title »', 'body' => 'Un testeur sélectionné a retiré sa candidature à « :title ». Vous pouvez choisir un autre candidat dans la liste d\'attente.'],
    ],
];
