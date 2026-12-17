<?php

namespace App\Modules\Billing\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Paiement, vu uniquement par le membre qui l'a fait. Jamais la réponse brute du prestataire. */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'plan' => $this->plan->code,
            'plan_name' => $this->plan->name(),
            'period' => $this->period,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'provider' => $this->provider,
            'failure_reason' => $this->failure_reason,
            'confirmed_at' => $this->confirmed_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
