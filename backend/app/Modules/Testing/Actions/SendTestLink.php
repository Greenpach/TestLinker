<?php

namespace App\Modules\Testing\Actions;

use App\Models\User;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Modules\Rewards\Support\RewardLedger;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestInvitation;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Notifications\TesterUpdate;
use App\Modules\Testing\Support\TestingAction;
use App\Support\StatusHistory\StatusTransitioner;

/**
 * Envoi (ou renvoi) du lien de test et des instructions (§6.4) : console_added → link_sent,
 * création de la participation « pas commencé ». Un renvoi remplace le lien en vigueur,
 * qui reste dans l'historique (superseded_at). Le lien ne part jamais par e-mail.
 */
class SendTestLink extends TestingAction
{
    public function __construct(RecruitmentLedger $ledger, StatusTransitioner $transitioner, private readonly RewardLedger $rewards)
    {
        parent::__construct($ledger, $transitioner);
    }

    public function __invoke(CampaignCandidate $candidate, User $actor, string $url, ?string $instructions): CampaignCandidate
    {
        [$candidate, $event] = $this->locked($candidate, $actor, function (CampaignCandidate $c, $campaign) use ($actor, $url, $instructions) {
            $this->requireTestingOpen($campaign);
            $this->requireStatus($c->status, [CandidateStatus::ConsoleAdded->value, CandidateStatus::LinkSent->value]);
            $resent = $c->status === CandidateStatus::LinkSent->value;

            TestInvitation::query()->where('campaign_candidate_id', $c->id)->whereNull('superseded_at')->update(['superseded_at' => now()]);
            $invitation = new TestInvitation(['test_url' => $url, 'instructions' => $instructions]);
            $invitation->forceFill(['campaign_candidate_id' => $c->id, 'sent_by' => $actor->id, 'sent_at' => now()])->save();
            // Un nouveau lien relance le délai avant rappel (Q5).
            $c->forceFill(['inactivity_reminded_at' => null])->saveQuietly();

            $participation = TestParticipation::query()->where('campaign_candidate_id', $c->id)->lockForUpdate()->first();
            if ($participation === null) {
                $participation = new TestParticipation;
                $participation->forceFill(['campaign_candidate_id' => $c->id, 'status' => ParticipationStatus::NotStarted->value])->save();
            } elseif ($participation->status === ParticipationStatus::Abandoned->value) {
                // Testeur de nouveau sélectionné après un abandon : la participation repart de zéro.
                $participation->forceFill([
                    'started_at' => null, 'completed_at' => null, 'validated_at' => null,
                    'disputed_at' => null, 'abandoned_at' => null, 'abandoned_by_tester' => false, 'status_reason' => null,
                ]);
                $this->moveParticipation($participation, ParticipationStatus::NotStarted, $actor, 'new_link');
            }
            // La récompense de la campagne (s'il y en a une) est annoncée au testeur.
            $this->rewards->announce($participation, $campaign, $actor);

            if (! $resent) {
                $c = $this->ledger->transition($c, CandidateStatus::LinkSent, $actor);
            }

            return [$c, $resent ? 'link_resent' : 'link_sent'];
        });

        $candidate->loadMissing('user')->user->notify(new TesterUpdate($candidate, $event));

        return $candidate;
    }
}
