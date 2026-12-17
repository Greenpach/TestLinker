<?php

namespace App\Modules\Recruitment\Http\Resources;

use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un candidat, vu par le propriétaire de la campagne. L'adresse e-mail de test n'est pas incluse :
 * son affichage, journalisé, arrive au lot 4 avec l'ajout dans la console.
 */
class CandidateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->user->profile;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'queue_position' => $this->queue_position,
            'member' => [
                'username' => $profile?->username,
                'avatar_url' => ImageStore::url($profile?->avatar_path),
                'country_code' => $profile?->show_country ? $this->user->country_code : null,
            ],
            'device' => $this->device ? DeviceSummary::from($this->device) : null,
            'consent' => $this->consent_at !== null,
            'reason' => $this->status_reason,
            'applied_at' => $this->applied_at?->toIso8601ZuluString(),
            'selected_at' => $this->selected_at?->toIso8601ZuluString(),
            'rejected_at' => $this->rejected_at?->toIso8601ZuluString(),
            'withdrawn_at' => $this->withdrawn_at?->toIso8601ZuluString(),
        ];
    }
}
