<?php

namespace App\Modules\Recruitment\Support;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Support\StatusHistory\StatusTransitioner;

/**
 * Règles partagées par toutes les opérations de recrutement. À appeler DANS une transaction,
 * après avoir verrouillé la campagne avec lockCampaign() : c'est ce verrou qui sérialise
 * les candidatures et les sélections simultanées (§6.2, §6.3).
 */
class RecruitmentLedger
{
    public function __construct(private readonly StatusTransitioner $transitioner) {}

    /** Verrouille la campagne (SELECT … FOR UPDATE) jusqu'à la fin de la transaction. */
    public function lockCampaign(int $campaignId): Campaign
    {
        return Campaign::query()->whereKey($campaignId)->lockForUpdate()->firstOrFail();
    }

    /** Relit la candidature verrouillée : son statut a pu changer depuis la requête. */
    public function lockCandidate(int $candidateId): CampaignCandidate
    {
        return CampaignCandidate::query()->whereKey($candidateId)->lockForUpdate()->firstOrFail();
    }

    public function activeCount(Campaign $campaign): int
    {
        return CampaignCandidate::query()->where('campaign_id', $campaign->id)->active()->count();
    }

    /** Change le statut d'une candidature et l'inscrit dans l'historique. */
    public function transition(CampaignCandidate $candidate, CandidateStatus $to, ?User $actor, ?string $reason = null): CampaignCandidate
    {
        /** @var CampaignCandidate */
        return $this->transitioner->transition($candidate, $to->value, CandidateStatus::transitions(), $actor, $reason);
    }

    /**
     * Recalcule les compteurs (jamais fusionnés, §11) puis ajuste le statut de la campagne :
     * pleine → recruitment_full et les candidatures en attente passent en liste d'attente (Q1) ;
     * une place libérée → de nouveau published. Aucune promotion automatique.
     *
     * @return list<CampaignCandidate> candidatures passées automatiquement en liste d'attente
     */
    public function settle(Campaign $campaign, ?User $actor): array
    {
        $active = $this->activeCount($campaign);
        $moved = [];

        if ($campaign->status === CampaignStatus::Published->value && $active >= $campaign->capacity) {
            $this->transitioner->transition($campaign, CampaignStatus::RecruitmentFull->value, CampaignStatus::transitions(), $actor, 'capacity_reached');
        } elseif ($campaign->status === CampaignStatus::RecruitmentFull->value && $active < $campaign->capacity) {
            $this->transitioner->transition($campaign, CampaignStatus::Published->value, CampaignStatus::transitions(), $actor, 'spot_freed');
        }

        if ($active >= $campaign->capacity) {
            $pending = CampaignCandidate::query()->where('campaign_id', $campaign->id)
                ->where('status', CandidateStatus::Pending->value)->orderBy('queue_position')->lockForUpdate()->get();
            foreach ($pending as $candidate) {
                $moved[] = $this->transition($candidate, CandidateStatus::Waitlisted, $actor, 'capacity_reached');
            }
        }

        $counts = CampaignCandidate::query()->where('campaign_id', $campaign->id)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        // Indicateurs déclaratifs (§2) : une participation abandonnée ne compte plus.
        $participations = TestParticipation::query()
            ->whereHas('candidate', fn ($q) => $q->where('campaign_id', $campaign->id))
            ->where('status', '!=', ParticipationStatus::Abandoned->value);

        $campaign->forceFill([
            'applications_count' => (int) $counts->sum(),
            'waitlisted_count' => (int) ($counts[CandidateStatus::Waitlisted->value] ?? 0),
            'selected_count' => $active,
            'console_added_count' => (int) ($counts[CandidateStatus::ConsoleAdded->value] ?? 0)
                + (int) ($counts[CandidateStatus::LinkSent->value] ?? 0),
            'link_sent_count' => (int) ($counts[CandidateStatus::LinkSent->value] ?? 0),
            'started_count' => (clone $participations)->whereNotNull('started_at')->count(),
            'completed_count' => (clone $participations)->whereNotNull('completed_at')->count(),
        ])->save();

        return $moved;
    }
}
