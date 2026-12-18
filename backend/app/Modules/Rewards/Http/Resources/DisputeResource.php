<?php

namespace App\Modules\Rewards\Http\Resources;

use App\Modules\Testing\Http\Resources\ParticipationResource;
use App\Modules\Testing\Http\Resources\TestReportResource;
use App\Support\Attachments\AttachmentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un litige vu par un modérateur : les deux versions, la participation, la récompense et les rapports envoyés.
 * L'e-mail de test n'y figure pas : il s'affiche à la demande et l'accès est journalisé (§5).
 */
class DisputeResource extends JsonResource
{
    /** Le détail d'un litige inclut les rapports du testeur ; pas la liste. */
    public bool $withReports = false;

    public function toArray(Request $request): array
    {
        $participation = $this->participation();
        $candidate = $participation->candidate;
        $campaign = $candidate->campaign;
        $developer = $campaign->application->owner;

        return [
            'id' => $this->id,
            'kind' => $this->kind(),
            'status' => $this->status,
            'outcome' => $this->outcome,
            // Qui a ouvert le litige : le développeur (participation) ou le testeur (récompense).
            'opened_by' => $this->opened_by === $candidate->user_id ? 'tester' : 'developer',
            'reason' => $this->reason,
            'response' => $this->response,
            'resolution' => $this->resolution,
            'opened_at' => $this->created_at->toIso8601ZuluString(),
            'responded_at' => $this->responded_at?->toIso8601ZuluString(),
            'resolved_at' => $this->resolved_at?->toIso8601ZuluString(),
            'resolved_by' => $this->resolver?->profile?->username,
            'campaign' => ['id' => $campaign->id, 'title' => $campaign->title],
            'tester' => ['username' => $candidate->user->profile?->username],
            'developer' => ['username' => $developer?->profile?->username],
            'participation' => new ParticipationResource($participation),
            'reward' => $participation->reward ? new RewardResource($participation->reward) : null,
            'attachments' => AttachmentResource::collection($this->attachments),
            'reports' => $this->when($this->withReports, fn () => TestReportResource::collection($participation->reports)),
        ];
    }
}
