<?php

namespace App\Modules\Rewards\Actions;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Modules\Rewards\Enums\RewardStatus;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Rewards\Notifications\RewardUpdate;
use App\Modules\Rewards\Support\Disputes;
use App\Modules\Rewards\Support\RewardLedger;
use App\Modules\Testing\Support\TestingAction;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Validation\ValidationException;

/**
 * Déclarations des deux parties sur une récompense due (§2, lot 5) : le développeur déclare l'avoir payée,
 * le testeur confirme la réception ou la conteste (ce qui ouvre un litige). La plateforme ne transfère aucun argent.
 */
class RewardActions extends TestingAction
{
    public function __construct(
        RecruitmentLedger $ledger,
        StatusTransitioner $transitioner,
        private readonly RewardLedger $rewards,
        private readonly Disputes $disputes,
    ) {
        parent::__construct($ledger, $transitioner);
    }

    public function declarePaid(CampaignCandidate $candidate, User $developer, ?string $note): RewardRecord
    {
        $record = $this->locked($candidate, $developer, function (CampaignCandidate $c) use ($developer, $note) {
            $record = $this->record($c, [RewardStatus::Due->value]);
            $record->forceFill(['paid_declared_at' => now(), 'payment_note' => $note]);

            return $this->rewards->move($record, RewardStatus::PaidDeclared, $developer);
        });
        $candidate->loadMissing('user')->user->notify(new RewardUpdate($candidate, 'reward.paid_declared', $note));

        return $record;
    }

    public function confirmReceived(CampaignCandidate $candidate, User $tester): RewardRecord
    {
        $record = $this->locked($candidate, $tester, function (CampaignCandidate $c) use ($tester) {
            $record = $this->record($c, [RewardStatus::PaidDeclared->value]);
            $record->forceFill(['received_at' => now()]);

            return $this->rewards->move($record, RewardStatus::Received, $tester);
        });
        $candidate->loadMissing('campaign')->campaign->owner()?->notify(new RewardUpdate($candidate, 'reward.received'));

        return $record;
    }

    /** Le testeur n'a pas reçu le paiement déclaré : la récompense est contestée et un litige s'ouvre. */
    public function contest(CampaignCandidate $candidate, User $tester, string $reason): RewardRecord
    {
        $record = $this->locked($candidate, $tester, function (CampaignCandidate $c, $campaign) use ($tester, $reason) {
            $record = $this->record($c, [RewardStatus::PaidDeclared->value]);
            $owner = $campaign->owner() ?? throw ValidationException::withMessages(['reward' => __('validation.invalid_transition')]);
            $record->forceFill(['contested_at' => now(), 'status_reason' => $reason]);
            $this->rewards->move($record, RewardStatus::Contested, $tester, $reason);
            $this->disputes->open($record, $tester, $owner, $reason);

            return $record;
        });
        $candidate->loadMissing('campaign')->campaign->owner()?->notify(new RewardUpdate($candidate, 'reward.contested', $reason));

        return $record;
    }

    /** @param list<string> $allowed */
    private function record(CampaignCandidate $candidate, array $allowed): RewardRecord
    {
        $participation = $this->participation($candidate);
        $record = RewardRecord::query()->where('participation_id', $participation->id)->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['reward' => __('validation.no_reward')]);
        $this->requireStatus($record->status, $allowed);

        return $record;
    }
}
