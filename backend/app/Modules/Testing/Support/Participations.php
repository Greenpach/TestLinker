<?php

namespace App\Modules\Testing\Support;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Validation\ValidationException;

/**
 * Règles de participation utilisées par le recrutement (retrait du testeur, annulation de sélection).
 * À appeler dans la transaction qui verrouille la campagne.
 */
class Participations
{
    public function __construct(private readonly StatusTransitioner $transitioner) {}

    /** Refuse le changement si le testeur a déjà déclaré la fin de son test (il faut alors valider ou contester). */
    public function ensureNotFinished(CampaignCandidate $candidate): void
    {
        $participation = TestParticipation::query()->where('campaign_candidate_id', $candidate->id)->first();
        if ($participation && $participation->statusEnum()->isFinished()) {
            throw ValidationException::withMessages(['status' => __('validation.participation_finished')]);
        }
    }

    /** Après link_sent, un retrait ou une annulation de sélection rend la participation « abandonnée » (Q4). */
    public function abandon(CampaignCandidate $candidate, ?User $actor, ?string $reason): void
    {
        $participation = TestParticipation::query()->where('campaign_candidate_id', $candidate->id)->lockForUpdate()->first();
        if ($participation === null || ! in_array(ParticipationStatus::Abandoned->value, ParticipationStatus::transitions()[$participation->status], true)) {
            return;
        }
        $participation->forceFill(['abandoned_at' => now(), 'status_reason' => $reason]);
        $this->transitioner->transition($participation, ParticipationStatus::Abandoned->value, ParticipationStatus::transitions(), $actor, $reason);
    }
}
