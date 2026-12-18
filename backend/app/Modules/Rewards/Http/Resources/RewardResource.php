<?php

namespace App\Modules\Rewards\Http\Resources;

use App\Support\Attachments\AttachmentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Récompense d'une participation, vue par le testeur concerné ou par le propriétaire de la campagne. */
class RewardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->status,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'due_at' => $this->due_at?->toIso8601ZuluString(),
            'paid_declared_at' => $this->paid_declared_at?->toIso8601ZuluString(),
            'payment_note' => $this->payment_note,
            'received_at' => $this->received_at?->toIso8601ZuluString(),
            'contested_at' => $this->contested_at?->toIso8601ZuluString(),
            'cancelled_at' => $this->cancelled_at?->toIso8601ZuluString(),
            'reason' => $this->status_reason,
            // Preuves de paiement jointes par le développeur (déclaratives, non vérifiées).
            'proofs' => AttachmentResource::collection($this->attachments),
        ];
    }
}
