<?php

namespace App\Modules\Testing\Actions;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Notifications\TesterUpdate;
use App\Modules\Testing\Support\TestingAction;

/**
 * Le développeur demande des précisions au testeur (§10.4), sans changer le statut de la participation.
 * La demande s'efface quand le testeur envoie un nouveau rapport.
 */
class RequestClarification extends TestingAction
{
    public function __invoke(CampaignCandidate $candidate, User $actor, string $message): TestParticipation
    {
        $participation = $this->locked($candidate, $actor, function (CampaignCandidate $c, $campaign) use ($message) {
            $this->requireTestingOpen($campaign, allowCompleted: true);
            $participation = $this->participation($c);
            $this->requireStatus($participation->status, [
                ParticipationStatus::Started->value,
                ParticipationStatus::FeedbackSubmitted->value,
                ParticipationStatus::Completed->value,
            ]);
            $participation->forceFill(['clarification_requested_at' => now(), 'clarification_request' => $message])->save();

            return $participation;
        });

        $candidate->loadMissing('user')->user->notify(new TesterUpdate($candidate, 'clarification_requested', $message));

        return $participation;
    }
}
