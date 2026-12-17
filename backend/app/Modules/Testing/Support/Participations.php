<?php

namespace App\Modules\Testing\Support;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Support\RewardLedger;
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
    public function __construct(
        private readonly StatusTransitioner $transitioner,
        private readonly RewardLedger $rewards,
    ) {}

    /** Refuse le changement si le testeur a déjà déclaré la fin de son test (il faut alors valider ou contester). */
    public function ensureNotFinished(CampaignCandidate $candidate): void
    {
        $participation = TestParticipation::query()->where('campaign_candidate_id', $candidate->id)->first();
        if ($participation && $participation->statusEnum()->isFinished()) {
            throw ValidationException::withMessages(['status' => __('validation.participation_finished')]);
        }
    }

    /** Après link_sent, un retrait ou une annulation de sélection rend la participation « abandonnée » (Q4) et annule la récompense annoncée. */
    public function abandon(CampaignCandidate $candidate, ?User $actor, ?string $reason): void
    {
        $participation = TestParticipation::query()->where('campaign_candidate_id', $candidate->id)->lockForUpdate()->first();
        if ($participation === null || ! in_array(ParticipationStatus::Abandoned->value, ParticipationStatus::transitions()[$participation->status], true)) {
            return;
        }
        // Seul un abandon décidé par le testeur lui-même compte dans sa réputation (Q16), pas une annulation de sélection.
        $byTester = $actor !== null && $actor->id === $candidate->user_id;
        $participation->forceFill(['abandoned_at' => now(), 'abandoned_by_tester' => $byTester, 'status_reason' => $reason]);
        $this->transitioner->transition($participation, ParticipationStatus::Abandoned->value, ParticipationStatus::transitions(), $actor, $reason);
        $this->rewards->cancel($participation, $actor, 'abandoned');
    }
}
