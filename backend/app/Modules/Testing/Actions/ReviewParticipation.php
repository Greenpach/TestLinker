<?php

namespace App\Modules\Testing\Actions;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Modules\Rewards\Support\Disputes;
use App\Modules\Rewards\Support\RewardLedger;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Notifications\TesterUpdate;
use App\Modules\Testing\Support\TestingAction;
use App\Support\StatusHistory\StatusTransitioner;

/**
 * Le développeur valide la participation terminée, ou la conteste avec un motif (§6.5).
 * Valider rend la récompense due ; contester ouvre un litige que le testeur peut commenter et qu'un modérateur tranche (lot 5).
 */
class ReviewParticipation extends TestingAction
{
    public function __construct(
        RecruitmentLedger $ledger,
        StatusTransitioner $transitioner,
        private readonly RewardLedger $rewards,
        private readonly Disputes $disputes,
    ) {
        parent::__construct($ledger, $transitioner);
    }

    public function validate(CampaignCandidate $candidate, User $actor): TestParticipation
    {
        return $this->review($candidate, $actor, ParticipationStatus::Validated, 'validated_at', null, 'validated');
    }

    public function contest(CampaignCandidate $candidate, User $actor, string $reason): TestParticipation
    {
        return $this->review($candidate, $actor, ParticipationStatus::Disputed, 'disputed_at', $reason, 'contested');
    }

    private function review(CampaignCandidate $candidate, User $actor, ParticipationStatus $to, string $dateField, ?string $reason, string $event): TestParticipation
    {
        $participation = $this->locked($candidate, $actor, function (CampaignCandidate $c, $campaign) use ($actor, $to, $dateField, $reason) {
            // Une campagne terminée peut encore être relue : la validation vient souvent après la fin.
            $this->requireTestingOpen($campaign, allowCompleted: true);
            $participation = $this->participation($c);
            $this->requireStatus($participation->status, [ParticipationStatus::Completed->value]);
            $participation->forceFill([$dateField => now(), 'status_reason' => $reason]);
            $participation = $this->moveParticipation($participation, $to, $actor, $reason);

            if ($to === ParticipationStatus::Validated) {
                $this->rewards->makeDue($participation, $campaign, $actor);
            } else {
                $this->disputes->open($participation, $actor, $c->user, (string) $reason);
            }

            return $participation;
        });

        $candidate->loadMissing('user')->user->notify(new TesterUpdate($candidate, $event, $reason));

        return $participation;
    }
}
