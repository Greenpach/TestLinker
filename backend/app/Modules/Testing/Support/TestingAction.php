<?php

namespace App\Modules\Testing\Support;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Socle des opérations sur les tests : même verrou que le recrutement (la campagne, puis la candidature),
 * recalcul des indicateurs dans la transaction, historique de chaque changement de statut.
 */
abstract class TestingAction
{
    public function __construct(
        protected readonly RecruitmentLedger $ledger,
        protected readonly StatusTransitioner $transitioner,
    ) {}

    /**
     * @template T
     *
     * @param  callable(CampaignCandidate, Campaign): T  $change
     * @return T
     */
    protected function locked(CampaignCandidate $candidate, ?User $actor, callable $change): mixed
    {
        return DB::transaction(function () use ($candidate, $actor, $change) {
            $campaign = $this->ledger->lockCampaign($candidate->campaign_id);
            $locked = $this->ledger->lockCandidate($candidate->id);

            $result = $change($locked, $campaign);
            $this->ledger->settle($campaign, $actor);

            return $result;
        });
    }

    protected function participation(CampaignCandidate $candidate): TestParticipation
    {
        return TestParticipation::query()->where('campaign_candidate_id', $candidate->id)->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['participation' => __('validation.no_test_link')]);
    }

    protected function moveParticipation(TestParticipation $participation, ParticipationStatus $to, ?User $actor, ?string $reason = null): TestParticipation
    {
        /** @var TestParticipation */
        return $this->transitioner->transition($participation, $to->value, ParticipationStatus::transitions(), $actor, $reason);
    }

    /** @param list<string> $allowed */
    protected function requireStatus(string $status, array $allowed, string $field = 'status'): void
    {
        if (! in_array($status, $allowed, true)) {
            throw ValidationException::withMessages([$field => __('validation.invalid_transition')]);
        }
    }

    protected function requireTestingOpen(Campaign $campaign, bool $allowCompleted = false): void
    {
        if (! $campaign->testingOpen() && ! ($allowCompleted && $campaign->status === CampaignStatus::Completed->value)) {
            throw ValidationException::withMessages(['campaign' => __('validation.testing_not_open')]);
        }
    }
}
