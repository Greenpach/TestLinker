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
];
