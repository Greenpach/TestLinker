<?php

namespace App\Modules\Billing\Gateways;

final readonly class CheckoutSession
{
    public function __construct(
        public string $url,
        public ?string $providerRef = null,
    ) {}
}
