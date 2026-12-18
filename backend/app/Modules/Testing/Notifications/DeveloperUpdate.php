<?php

namespace App\Modules\Testing\Notifications;

use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Activité d'un testeur, pour le développeur : started, report_submitted, completed (déclarations du testeur), inactive (rappel Q5). */
class DeveloperUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly CampaignCandidate $candidate,
        public readonly string $event,
    ) {}

    public function via(object $notifiable): array
    {
        // La fin déclarée (valider ou contester) et un testeur inactif (décider) appellent une action du développeur.
        return in_array($this->event, ['completed', 'inactive'], true) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $campaign = $this->candidate->loadMissing('campaign')->campaign;

        return (new MailMessage)
            ->subject(__("notifications.testing.dev_{$this->event}.subject", ['title' => $campaign->title]))
            ->line(__("notifications.testing.dev_{$this->event}.body", ['title' => $campaign->title, 'username' => $this->username()]))
            ->action(__('notifications.campaign.action'), rtrim(config('app.frontend_url'), '/').'/dev/campaigns/'.$campaign->id);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'testing.dev_'.$this->event,
            'campaign_id' => $this->candidate->campaign_id,
            'campaign_title' => $this->candidate->loadMissing('campaign')->campaign->title,
            'candidate_id' => $this->candidate->id,
            'username' => $this->username(),
        ];
    }

    private function username(): ?string
    {
        return $this->candidate->loadMissing('user.profile')->user->profile?->username;
    }
}
