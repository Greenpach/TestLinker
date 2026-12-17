<?php

namespace App\Modules\Recruitment\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Notifications\SpotFreed;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Modules\Testing\Support\Participations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Le candidat retire sa candidature (§6.1). Si elle était sélectionnée, la place est libérée
 * et le développeur est prévenu ; personne n'est promu automatiquement.
 */
class WithdrawCandidacy
{
    public function __construct(
        private readonly RecruitmentLedger $ledger,
        private readonly Participations $participations,
    ) {}

    public function __invoke(CampaignCandidate $candidate, User $user): CampaignCandidate
    {
        [$candidate, $wasActive, $campaign] = DB::transaction(function () use ($candidate, $user) {
            $campaign = $this->ledger->lockCampaign($candidate->campaign_id);
            $locked = $this->ledger->lockCandidate($candidate->id);

            if (! in_array(CandidateStatus::Withdrawn->value, CandidateStatus::transitions()[$locked->status], true)
                || in_array($campaign->status, [CampaignStatus::Completed->value, CampaignStatus::Archived->value], true)) {
                throw ValidationException::withMessages(['status' => __('validation.invalid_transition')]);
            }

            // Après la fin déclarée du test, le développeur doit d'abord valider ou contester.
            $this->participations->ensureNotFinished($locked);

            $wasActive = $locked->statusEnum()->isActive();
            $this->participations->abandon($locked, $user, 'withdrawn');
            $locked->forceFill(['withdrawn_at' => now()]);
            $locked = $this->ledger->transition($locked, CandidateStatus::Withdrawn, $user);
            $this->ledger->settle($campaign, $user);

            return [$locked, $wasActive, $campaign];
        });

        if ($wasActive) {
            $campaign->owner()?->notify(new SpotFreed($candidate, byCandidate: true));
        }

        return $candidate;
    }
}
