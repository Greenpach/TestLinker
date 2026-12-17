<?php

namespace App\Modules\Testing\Actions;

use App\Models\User;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Notifications\DeveloperUpdate;
use App\Modules\Testing\Support\TestingAction;

/** Le testeur déclare le début puis la fin de son test (§6.5). Déclaratif : rien n'est vérifié. */
class DeclareParticipation extends TestingAction
{
    public function start(CampaignCandidate $candidate, User $tester): TestParticipation
    {
        return $this->declare($candidate, $tester, [ParticipationStatus::NotStarted->value], ParticipationStatus::Started, 'started_at', 'started');
    }

    public function complete(CampaignCandidate $candidate, User $tester): TestParticipation
    {
        return $this->declare($candidate, $tester, [ParticipationStatus::Started->value, ParticipationStatus::FeedbackSubmitted->value], ParticipationStatus::Completed, 'completed_at', 'completed');
    }

    /** @param list<string> $from */
    private function declare(CampaignCandidate $candidate, User $tester, array $from, ParticipationStatus $to, string $dateField, string $event): TestParticipation
    {
        $participation = $this->locked($candidate, $tester, function (CampaignCandidate $c, $campaign) use ($tester, $from, $to, $dateField) {
            $this->requireTestingOpen($campaign);
            $this->requireStatus($c->status, [CandidateStatus::LinkSent->value]);
            $participation = $this->participation($c);
            $this->requireStatus($participation->status, $from);
            $participation->forceFill([$dateField => now()]);

            return $this->moveParticipation($participation, $to, $tester);
        });

        $candidate->loadMissing('campaign')->campaign->owner()?->notify(new DeveloperUpdate($candidate, $event));

        return $participation;
    }
}
