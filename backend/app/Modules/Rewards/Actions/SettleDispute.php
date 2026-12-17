<?php

namespace App\Modules\Rewards\Actions;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Modules\Rewards\Enums\DisputeOutcome;
use App\Modules\Rewards\Enums\DisputeStatus;
use App\Modules\Rewards\Enums\RewardStatus;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Rewards\Notifications\RewardUpdate;
use App\Modules\Rewards\Support\RewardLedger;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Support\TestingAction;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Validation\ValidationException;

/**
 * Vie d'un litige : l'autre partie répond, l'auteur le retire, ou un modérateur tranche.
 *
 * - Participation contestée par le développeur : si le testeur l'emporte (ou si le développeur retire sa contestation),
 *   la participation est validée et la récompense devient due ; sinon elle n'est pas validée (rejected) et la récompense est annulée.
 * - Réception de récompense contestée par le testeur : s'il l'emporte, la récompense redevient due (paiement à refaire) ;
 *   sinon (ou s'il retire sa contestation) elle est considérée comme reçue.
 */
class SettleDispute extends TestingAction
{
    public function __construct(
        RecruitmentLedger $ledger,
        StatusTransitioner $transitioner,
        private readonly RewardLedger $rewards,
    ) {
        parent::__construct($ledger, $transitioner);
    }

    /** L'autre partie donne sa version (modifiable tant que le litige est ouvert). */
    public function respond(Dispute $dispute, User $user, string $text): Dispute
    {
        if ($dispute->respondent_id !== $user->id) {
            abort(404);
        }
        $dispute = $this->locked($this->candidateOf($dispute), $user, function () use ($dispute, $text) {
            $locked = $this->lockOpen($dispute);
            $locked->forceFill(['response' => $text, 'responded_at' => now()])->save();

            return $locked;
        });
        $dispute->loadMissing('opener')->opener?->notify(new RewardUpdate($this->candidateOf($dispute), 'dispute.responded'));

        return $dispute;
    }

    /** L'auteur retire son litige : l'autre partie obtient gain de cause. */
    public function withdraw(Dispute $dispute, User $user): Dispute
    {
        if ($dispute->opened_by !== $user->id) {
            abort(404);
        }
        $dispute = $this->close($dispute, $user, DisputeOutcome::Withdrawn, null);
        $dispute->loadMissing('respondent')->respondent?->notify(new RewardUpdate($this->candidateOf($dispute), 'dispute.withdrawn'));

        return $dispute;
    }

    public function resolve(Dispute $dispute, User $moderator, DisputeOutcome $outcome, string $resolution): Dispute
    {
        if ($dispute->involves($moderator)) {
            // Un modérateur ne tranche pas un litige où il est partie.
            throw ValidationException::withMessages(['dispute' => __('validation.dispute_own')]);
        }
        $dispute = $this->close($dispute, $moderator, $outcome, $resolution);
        $candidate = $this->candidateOf($dispute);
        foreach ([$dispute->loadMissing('opener')->opener, $dispute->loadMissing('respondent')->respondent] as $party) {
            $party?->notify(new RewardUpdate($candidate, 'dispute.resolved', $resolution));
        }

        return $dispute;
    }

    private function close(Dispute $dispute, User $actor, DisputeOutcome $outcome, ?string $resolution): Dispute
    {
        return $this->locked($this->candidateOf($dispute), $actor, function (CampaignCandidate $c, $campaign) use ($dispute, $actor, $outcome, $resolution) {
            $locked = $this->lockOpen($dispute);
            $openerWins = $outcome === DisputeOutcome::InFavorOfOpener;
            $reason = $resolution ?? 'dispute_withdrawn';

            if ($locked->kind() === 'participation') {
                $participation = $this->participation($c);
                $this->requireStatus($participation->status, [ParticipationStatus::Disputed->value]);
                if ($openerWins) {
                    $participation->forceFill(['status_reason' => $resolution]);
                    $this->moveParticipation($participation, ParticipationStatus::Rejected, $actor, $reason);
                    $this->rewards->cancel($participation, $actor, 'participation_rejected');
                } else {
                    $participation->forceFill(['validated_at' => now()]);
                    $this->moveParticipation($participation, ParticipationStatus::Validated, $actor, $reason);
                    $this->rewards->makeDue($participation, $campaign, $actor);
                }
            } else {
                $record = RewardRecord::query()->whereKey($locked->disputable_id)->lockForUpdate()->firstOrFail();
                $this->requireStatus($record->status, [RewardStatus::Contested->value]);
                if ($openerWins) {
                    $record->forceFill(['paid_declared_at' => null, 'payment_note' => null, 'due_at' => now()]);
                    $this->rewards->move($record, RewardStatus::Due, $actor, $reason);
                } else {
                    $record->forceFill(['received_at' => now()]);
                    $this->rewards->move($record, RewardStatus::Received, $actor, $reason);
                }
            }

            $locked->forceFill([
                'outcome' => $outcome->value,
                'resolution' => $resolution,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ]);
            $to = $outcome === DisputeOutcome::Withdrawn ? DisputeStatus::Withdrawn : DisputeStatus::Resolved;
            $this->transitioner->transition($locked, $to->value, DisputeStatus::transitions(), $actor, $resolution);

            return $locked;
        });
    }

    private function lockOpen(Dispute $dispute): Dispute
    {
        $locked = Dispute::query()->whereKey($dispute->id)->lockForUpdate()->firstOrFail();
        if (! $locked->isOpen()) {
            throw ValidationException::withMessages(['dispute' => __('validation.dispute_closed')]);
        }

        return $locked;
    }

    private function candidateOf(Dispute $dispute): CampaignCandidate
    {
        $subject = $dispute->disputable_type === 'reward_record'
            ? RewardRecord::query()->findOrFail($dispute->disputable_id)->participation_id
            : $dispute->disputable_id;

        return TestParticipation::query()->with('candidate')->findOrFail($subject)->candidate;
    }
}
