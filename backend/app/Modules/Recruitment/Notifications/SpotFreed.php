<?php

namespace App\Modules\Recruitment\Notifications;

use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * « Place libérée », pour le développeur (§6.1, Q2) : un sélectionné s'est retiré ou a été désélectionné.
 * Aucune promotion automatique : c'est au développeur de choisir dans la liste d'attente.
 */
class SpotFreed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly CampaignCandidate $candidate,
        public readonly bool $byCandidate,
    ) {}

    public function via(object $notifiable): array
    {
        // Après sa propre annulation de sélection, le développeur n'a pas besoin d'un e-mail.
        return $this->byCandidate ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $campaign = $this->candidate->loadMissing('campaign')->campaign;

        return (new MailMessage)
            ->subject(__('notifications.recruitment.spot_freed.subject', ['title' => $campaign->title]))
            ->line(__('notifications.recruitment.spot_freed.body', ['title' => $campaign->title]))
            ->action(__('notifications.campaign.action'), rtrim(config('app.frontend_url'), '/').'/dev/campaigns/'.$campaign->id);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'recruitment.spot_freed',
            'campaign_id' => $this->candidate->campaign_id,
            'campaign_title' => $this->candidate->loadMissing('campaign')->campaign->title,
            'candidate_id' => $this->candidate->id,
            'by_candidate' => $this->byCandidate,
        ];
    }
}
