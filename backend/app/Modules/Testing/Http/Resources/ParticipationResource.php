<?php

namespace App\Modules\Testing\Http\Resources;

use App\Modules\Rewards\Http\Resources\DisputeSummaryResource;
use App\Modules\Rewards\Http\Resources\RewardResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Participation, vue par le testeur concerné ou par le propriétaire de la campagne. */
class ParticipationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->status,
            'started_at' => $this->started_at?->toIso8601ZuluString(),
            'completed_at' => $this->completed_at?->toIso8601ZuluString(),
            'validated_at' => $this->validated_at?->toIso8601ZuluString(),
            'disputed_at' => $this->disputed_at?->toIso8601ZuluString(),
            'abandoned_at' => $this->abandoned_at?->toIso8601ZuluString(),
            'reason' => $this->status_reason,
            'reports_count' => (int) ($this->reports_count ?? 0),
            // Demande de précisions du développeur, en attente d'un nouveau rapport (§10.4).
            'clarification' => $this->clarification_requested_at ? [
                'requested_at' => $this->clarification_requested_at->toIso8601ZuluString(),
                'message' => $this->clarification_request,
            ] : null,
            // when() et non whenLoaded() : une relation chargée mais vide doit donner null, pas disparaître.
            'reward' => $this->when($this->relationLoaded('reward'), fn () => $this->reward ? new RewardResource($this->reward) : null),
            // Le litige le plus récent : sur la récompense s'il y en a un, sinon sur la participation.
            'dispute' => $this->when($this->relationLoaded('latestDispute'), function () {
                $dispute = ($this->relationLoaded('reward') ? $this->reward?->latestDispute : null) ?? $this->latestDispute;

                return $dispute ? new DisputeSummaryResource($dispute) : null;
            }),
        ];
    }
}
