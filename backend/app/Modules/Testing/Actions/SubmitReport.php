<?php

namespace App\Modules\Testing\Actions;

use App\Models\User;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestReport;
use App\Modules\Testing\Notifications\DeveloperUpdate;
use App\Modules\Testing\Support\TestingAction;
use Illuminate\Validation\ValidationException;

/** Le testeur envoie un rapport (§6.5). Le premier rapport fait passer la participation à « retour envoyé ». */
class SubmitReport extends TestingAction
{
    /** @param array<string, mixed> $data */
    public function __invoke(CampaignCandidate $candidate, User $tester, array $data): TestReport
    {
        $report = $this->locked($candidate, $tester, function (CampaignCandidate $c, $campaign) use ($tester, $data) {
            $this->requireTestingOpen($campaign);
            $this->requireStatus($c->status, [CandidateStatus::LinkSent->value]);
            $participation = $this->participation($c);
            if (! $participation->statusEnum()->acceptsReports()) {
                throw ValidationException::withMessages(['participation' => __('validation.reports_closed')]);
            }

            $report = $participation->reports()->create($data);
            // Un nouveau rapport répond à une éventuelle demande de précisions (§10.4).
            if ($participation->clarification_requested_at !== null) {
                $participation->forceFill(['clarification_requested_at' => null, 'clarification_request' => null])->save();
            }
            if ($participation->status === ParticipationStatus::Started->value) {
                $this->moveParticipation($participation, ParticipationStatus::FeedbackSubmitted, $tester);
            }

            return $report;
        });

        $candidate->loadMissing('campaign')->campaign->owner()?->notify(new DeveloperUpdate($candidate, 'report_submitted'));

        return $report;
    }
}
