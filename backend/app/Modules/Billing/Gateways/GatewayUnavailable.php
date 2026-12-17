<?php

namespace App\Modules\Billing\Gateways;

use RuntimeException;

/** Le prestataire n'a pas répondu ou a refusé la demande (clés manquantes, service indisponible…). */
class GatewayUnavailable extends RuntimeException {}
