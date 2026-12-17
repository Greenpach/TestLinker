<?php

namespace App\Modules\Recruitment\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Notifications\CandidacyStatusChanged;
use App\Modules\Recruitment\Notifications\SpotFreed;
use App\Modules\Recruitment\Support\CapacityReached;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Modules\Testing\Support\Participations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Décisions du développeur sur une candidature (§6.1, §6.3, Q2, Q3) :
 * sélectionner, refuser, annuler une sélection, revenir sur un refus.
 * Toujours sous verrou de la campagne, avec recomptage dans la transaction.
 */
class DecideCandidacy
{
    /** Le recrutement est géré tant que la campagne est publiée ou complète. */
    private const RECRUITING = [CampaignStatus::Published, CampaignStatus::RecruitmentFull];

    public function __construct(
        private readonly RecruitmentLedger $ledger,
        private readonly Participations $participations,
    ) {}

    public function select(CampaignCandidate $candidate, User $actor): CampaignCandidate
    {
        return $this->run($candidate, $actor, function (CampaignCandidate $c, $campaign) use ($actor) {
            $this->requireStatus($c, CandidateStatus::awaitingValues());
            $this->requireCampaign($campaign, self::RECRUITING);
            if ($this->ledger->activeCount($campaign) >= $campaign->capacity) {
                throw new CapacityReached;
            }
            $c->forceFill(['selected_at' => now(), 'status_reason' => null]);

            return [$this->ledger->transition($c, CandidateStatus::Selected, $actor), 'selected', false];
        });
    }

    public function reject(CampaignCandidate $candidate, User $actor, ?string $reason): CampaignCandidate
    {
        return $this->run($candidate, $actor, function (CampaignCandidate $c, $campaign) use ($actor, $reason) {
            $this->requireStatus($c, CandidateStatus::awaitingValues());
            $c->forceFill(['rejected_at' => now(), 'status_reason' => $reason]);

            return [$this->ledger->transition($c, CandidateStatus::Rejected, $actor, $reason), 'rejected', false];
        });
    }

    /** Annulation d'une sélection : motif obligatoire, la place est libérée (Q2). */
    public function deselect(CampaignCandidate $candidate, User $actor, string $reason): CampaignCandidate
    {
        return $this->run($candidate, $actor, function (CampaignCandidate $c, $campaign) use ($actor, $reason) {
            $this->requireStatus($c, CandidateStatus::activeValues());
            $this->participations->ensureNotFinished($c);
            $this->participations->abandon($c, $actor, $reason);
            $c->forceFill(['rejected_at' => now(), 'status_reason' => $reason]);

            return [$this->ledger->transition($c, CandidateStatus::Rejected, $actor, $reason), 'deselected', true];
        });
    }

    /** Retour sur un refus : la candidature revient en liste d'attente, à sa position d'origine (Q3). */
    public function restore(CampaignCandidate $candidate, User $actor, string $reason): CampaignCandidate
    {
        return $this->run($candidate, $actor, function (CampaignCandidate $c, $campaign) use ($actor, $reason) {
            $this->requireStatus($c, [CandidateStatus::Rejected->value]);
            $this->requireCampaign($campaign, self::RECRUITING);
            $c->forceFill(['rejected_at' => null, 'status_reason' => $reason]);

            return [$this->ledger->transition($c, CandidateStatus::Waitlisted, $actor, $reason), 'restored', false];
        });
    }

    /**
     * @param  callable(CampaignCandidate, Campaign): array{0: CampaignCandidate, 1: string, 2: bool}  $change
     */
    private function run(CampaignCandidate $candidate, User $actor, callable $change): CampaignCandidate
    {
        [$candidate, $event, $spotFreed, $moved, $campaign] = DB::transaction(function () use ($candidate, $actor, $change) {
            $campaign = $this->ledger->lockCampaign($candidate->campaign_id);
            $locked = $this->ledger->lockCandidate($candidate->id);

            [$updated, $event, $spotFreed] = $change($locked, $campaign);
            $moved = $this->ledger->settle($campaign, $actor);

            return [$updated, $event, $spotFreed, $moved, $campaign];
        });

        // Notifications envoyées après la validation de la transaction (file d'attente).
        $candidate->loadMissing('user')->user->notify(new CandidacyStatusChanged($candidate, $event));
        CandidacyStatusChanged::sendMany($moved, 'waitlisted');
        if ($spotFreed) {
            $campaign->owner()?->notify(new SpotFreed($candidate, byCandidate: false));
        }

        return $candidate;
    }

    /** @param list<string> $allowed */
    private function requireStatus(CampaignCandidate $candidate, array $allowed): void
    {
        if (! in_array($candidate->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => __('validation.invalid_transition')]);
        }
    }

    /** @param list<CampaignStatus> $allowed */
    private function requireCampaign($campaign, array $allowed): void
    {
        if (! in_array($campaign->statusEnum(), $allowed, true)) {
            throw ValidationException::withMessages(['campaign' => __('validation.recruitment_not_open')]);
        }
    }
}
