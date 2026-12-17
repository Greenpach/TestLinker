<?php

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Enums\PaymentStatus;

/** Statut d'un paiement tel que le prestataire le donne, avec le montant réellement payé. */
final readonly class GatewayStatus
{
    public function __construct(
        public PaymentStatus $status,
        public ?string $amount = null,
        public ?string $currency = null,
        public ?string $providerRef = null,
        public ?string $reason = null,
        public array $raw = [],
    ) {}
}
