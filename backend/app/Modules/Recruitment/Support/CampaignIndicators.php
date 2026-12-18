<?php

namespace App\Modules\Recruitment\Support;

use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Enums\RewardStatus;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestInvitation;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Models\TestReport;

/**
 * Indicateurs complémentaires d'une campagne (§11.4), pour son propriétaire.
 * Les indicateurs principaux (sélectionnés, ajoutés en console, liens, commencés, terminés)
 * sont tenus à jour par RecruitmentLedger ; ceux-ci sont calculés à la demande.
 */
class CampaignIndicators
{
    /** @return array<string, int> */
    public static function for(Campaign $campaign): array
    {
        $candidates = CampaignCandidate::query()->where('campaign_id', $campaign->id);
        $participations = TestParticipation::query()
            ->whereHas('candidate', fn ($q) => $q->where('campaign_id', $campaign->id));
        $rewards = RewardRecord::query()->whereIn('participation_id', (clone $participations)->select('id'))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'rejected' => (clone $candidates)->where('status', CandidateStatus::Rejected->value)->count(),
            'withdrawn' => (clone $candidates)->where('status', CandidateStatus::Withdrawn->value)->count(),
            'links_viewed' => TestInvitation::query()->current()->whereNotNull('viewed_at')
                ->whereIn('campaign_candidate_id', (clone $candidates)->select('id'))->count(),
            'in_progress' => (clone $participations)->whereIn('status', [
                ParticipationStatus::Started->value, ParticipationStatus::FeedbackSubmitted->value,
            ])->count(),
            'abandoned' => (clone $participations)->where('status', ParticipationStatus::Abandoned->value)->count(),
            'reports' => TestReport::query()->whereIn('participation_id', (clone $participations)->select('id'))->count(),
            'rewards_due' => (int) ($rewards[RewardStatus::Due->value] ?? 0),
            'rewards_paid_declared' => (int) ($rewards[RewardStatus::PaidDeclared->value] ?? 0),
            'rewards_received' => (int) ($rewards[RewardStatus::Received->value] ?? 0),
            'rewards_contested' => (int) ($rewards[RewardStatus::Contested->value] ?? 0),
        ];
    }
}
