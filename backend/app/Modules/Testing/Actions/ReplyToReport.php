<?php

namespace App\Modules\Testing\Actions;

use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Models\TestReport;
use App\Modules\Testing\Notifications\TesterUpdate;

/** Le développeur marque un rapport comme traité et peut y répondre ; le testeur est prévenu. */
class ReplyToReport
{
    public function __invoke(CampaignCandidate $candidate, TestReport $report, ?string $reply): TestReport
    {
        $report->forceFill(['developer_reply' => $reply, 'handled_at' => $report->handled_at ?? now()])->save();

        $candidate->loadMissing('user')->user->notify(new TesterUpdate($candidate, 'report_replied'));

        return $report;
    }
}
