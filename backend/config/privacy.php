<?php

return [
    /*
     * Conservation des données (décision Q11) : 24 mois après la fin d'une campagne, ses données
     * personnelles sont anonymisées par la tâche planifiée « privacy:anonymize ».
     */
    'retention_months' => (int) env('DATA_RETENTION_MONTHS', 24),
];
