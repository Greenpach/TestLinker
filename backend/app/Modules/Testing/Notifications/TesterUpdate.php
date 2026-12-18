<?php

namespace App\Modules\Testing\Notifications;

use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Nouvelles du test, pour le testeur : console_added, link_sent, link_resent, validated, contested, report_replied.
 * L'e-mail ne contient jamais le lien de test : il renvoie vers l'espace sécurisé (§6.4).
 */
class TesterUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    private const MAILED = ['link_sent', 'link_resent', 'validated', 'contested', 'clarification_requested'];

    public function __construct(
        public readonly CampaignCandidate $candidate,
        public readonly string $event,
        public readonly ?string $reason = null,
    ) {}

    public function via(object $notifiable): array
    {
        return in_array($this->event, self::MAILED, true) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->candidate->loadMissing('campaign')->campaign->title;
        $mail = (new MailMessage)
            ->subject(__("notifications.testing.{$this->event}.subject", ['title' => $title]))
            ->line(__("notifications.testing.{$this->event}.body", ['title' => $title]));

        if ($this->reason) {
            $mail->line(__('notifications.campaign.reason', ['reason' => $this->reason]));
        }

        return $mail->action(__('notifications.testing.action'), rtrim(config('app.frontend_url'), '/').'/candidacies/'.$this->candidate->id.'/test');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'testing.'.$this->event,
            'campaign_id' => $this->candidate->campaign_id,
            'campaign_title' => $this->candidate->loadMissing('campaign')->campaign->title,
            'candidate_id' => $this->candidate->id,
            'reason' => $this->reason,
        ];
    }
}
