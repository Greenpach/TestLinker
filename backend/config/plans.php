<?php

// Valeur de secours de l'offre gratuite, si la table « plans » ne contient pas encore l'offre « free ».
// Depuis le lot 6, les offres (prix, quotas) sont en base : voir App\Modules\Billing\Support\Plans.
return [
    'free' => [
        'max_active_campaigns' => 2,
    ],
];
