<?php

namespace App\Modules\Testing\Http\Resources;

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
        ];
    }
}
