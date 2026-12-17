<?php

// Abonnements et paiement (lot 6, Q10). Les offres elles-mêmes (prix, quotas) sont en base, table « plans ».
return [
    // Prestataire : « cinetpay » en production, « fake » (simulé) en local et dans les tests.
    'gateway' => env('BILLING_GATEWAY', 'fake'),

    'cinetpay' => [
        'base_url' => env('CINETPAY_BASE_URL', 'https://api-checkout.cinetpay.com'),
        'api_key' => env('CINETPAY_API_KEY'),
        'site_id' => env('CINETPAY_SITE_ID'),
        // Clé secrète : sert à vérifier la signature (x-token) des notifications.
        'secret_key' => env('CINETPAY_SECRET_KEY'),
        // ALL, MOBILE_MONEY, CREDIT_CARD ou WALLET.
        'channels' => env('CINETPAY_CHANNELS', 'ALL'),
    ],

    // Rappel envoyé avant la fin d'une période payée (il n'y a pas de renouvellement automatique).
    'expiry_reminder_days' => (int) env('BILLING_EXPIRY_REMINDER_DAYS', 7),

    // Un paiement sans réponse du prestataire après ce délai est considéré comme abandonné.
    'pending_timeout_hours' => (int) env('BILLING_PENDING_TIMEOUT_HOURS', 48),
];
