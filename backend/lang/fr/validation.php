<?php

// Messages de validation en français (les règles non listées retombent sur l'anglais).
return [
    'accepted' => 'Vous devez accepter :attribute.',
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'current_password' => 'Le mot de passe est incorrect.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'in' => 'La valeur du champ :attribute est invalide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'file' => 'Le fichier :attribute ne doit pas dépasser :max kilo-octets.',
        'array' => 'Le champ :attribute ne doit pas contenir plus de :max éléments.',
    ],
    'min' => [
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
        'numeric' => 'Le champ :attribute doit être au moins :min.',
        'file' => 'Le fichier :attribute doit faire au moins :min kilo-octets.',
        'array' => 'Le champ :attribute doit contenir au moins :min éléments.',
    ],
    'password' => [
        'letters' => 'Le champ :attribute doit contenir au moins une lettre.',
        'mixed' => 'Le champ :attribute doit contenir au moins une majuscule et une minuscule.',
        'numbers' => 'Le champ :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le champ :attribute doit contenir au moins un symbole.',
        'uncompromised' => 'Ce mot de passe est apparu dans une fuite de données. Choisissez-en un autre.',
    ],
    'regex' => 'Le format du champ :attribute est invalide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être une chaîne de caractères.',
    'unique' => 'Cette valeur de :attribute est déjà utilisée.',
    'url' => 'Le champ :attribute doit être une URL valide.',

    // Règles propres à TestLinker
    'username_format' => 'Le pseudonyme doit contenir 3 à 30 caractères : lettres, chiffres, tirets ou _.',
    'username_reserved' => 'Ce pseudonyme est réservé.',
    'username_taken' => 'Ce pseudonyme est déjà pris.',
    'devices_limit' => 'Vous ne pouvez pas enregistrer plus de :max appareils.',

    'attributes' => [
        'username' => 'pseudonyme',
        'email' => 'adresse e-mail',
        'password' => 'mot de passe',
        'current_password' => 'mot de passe actuel',
        'country_code' => 'pays',
        'locale' => 'langue',
        'accept_terms' => 'les conditions d\'utilisation',
        'accept_privacy' => 'la politique de confidentialité',
        'bio' => 'biographie',
        'kind' => 'type d\'appareil',
        'model' => 'modèle',
        'os_name' => 'système',
        'os_version' => 'version du système',
        'browser' => 'navigateur',
    ],
];
