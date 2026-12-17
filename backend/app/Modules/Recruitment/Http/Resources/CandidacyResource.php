<?php

namespace App\Modules\Recruitment\Http\Resources;

use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Ma candidature, vue par le candidat lui-même : il voit son propre e-mail de test (§5). */
class CandidacyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $campaign = $this->campaign;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'queue_position' => $this->queue_position,
            'testing_email' => $this->testing_email,
            'device' => $this->device ? DeviceSummary::from($this->device) : null,
            'reason' => $this->status_reason,
            'applied_at' => $this->applied_at?->toIso8601ZuluString(),
            'selected_at' => $this->selected_at?->toIso8601ZuluString(),
            'rejected_at' => $this->rejected_at?->toIso8601ZuluString(),
            'withdrawn_at' => $this->withdrawn_at?->toIso8601ZuluString(),
            'campaign' => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'status' => $campaign->status,
                'application' => [
                    'name' => $campaign->application->name,
                    'icon_url' => ImageStore::url($campaign->application->icon_path),
                ],
            ],
        ];
    }
}
