<?php

namespace App\Modules\Recruitment\Notifications;

use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Nouvelle candidature, pour le développeur. Notification interne seulement, pour ne pas inonder sa boîte. */
class CandidacyReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly CampaignCandidate $candidate) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $campaign = $this->candidate->loadMissing('campaign')->campaign;

        return [
            'kind' => 'recruitment.candidacy_received',
            'campaign_id' => $campaign->id,
            'campaign_title' => $campaign->title,
            'candidate_id' => $this->candidate->id,
            'candidate_username' => $this->candidate->loadMissing('user.profile')->user->profile?->username,
            'waitlisted' => $this->candidate->status === 'waitlisted',
        ];
    }
}
