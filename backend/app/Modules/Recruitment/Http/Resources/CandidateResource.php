<?php

namespace App\Modules\Recruitment\Http\Resources;

use App\Modules\Testing\Http\Resources\ParticipationResource;
use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un candidat, vu par le propriétaire de la campagne. L'adresse e-mail de test n'est pas incluse :
 * elle s'affiche à la demande, pour un candidat sélectionné, et chaque affichage est journalisé.
 * Le lien de test n'y figure pas non plus (historique dédié).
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
            'has_testing_email' => $this->testing_email !== null,
            'reason' => $this->status_reason,
            'applied_at' => $this->applied_at?->toIso8601ZuluString(),
            'selected_at' => $this->selected_at?->toIso8601ZuluString(),
            'rejected_at' => $this->rejected_at?->toIso8601ZuluString(),
            'withdrawn_at' => $this->withdrawn_at?->toIso8601ZuluString(),
            'console_added_at' => $this->console_added_at?->toIso8601ZuluString(),
            'link' => $this->currentInvitation ? [
                'sent_at' => $this->currentInvitation->sent_at->toIso8601ZuluString(),
                'viewed_at' => $this->currentInvitation->viewed_at?->toIso8601ZuluString(),
            ] : null,
            'participation' => $this->participation ? new ParticipationResource($this->participation) : null,
        ];
    }
}
