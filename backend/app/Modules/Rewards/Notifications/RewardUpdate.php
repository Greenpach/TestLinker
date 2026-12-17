<?php

namespace App\Modules\Rewards\Notifications;

use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Récompenses et litiges, pour le testeur ou le développeur.
 * Événements : reward.paid_declared, reward.received, reward.contested,
 * dispute.opened, dispute.responded, dispute.withdrawn, dispute.resolved.
 */
class RewardUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    private const MAILED = ['reward.paid_declared', 'reward.contested', 'dispute.opened', 'dispute.resolved'];

    public function __construct(
        public readonly CampaignCandidate $candidate,
        public readonly string $event,
        public readonly ?string $detail = null,
    ) {}

    public function via(object $notifiable): array
    {
        return in_array($this->event, self::MAILED, true) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->title();
        $mail = (new MailMessage)
            ->subject(__("notifications.{$this->event}.subject", ['title' => $title]))
            ->line(__("notifications.{$this->event}.body", ['title' => $title]));

        if ($this->detail) {
            $mail->line(__('notifications.campaign.reason', ['reason' => $this->detail]));
        }

        return $mail->action(__('notifications.testing.action'), rtrim(config('app.frontend_url'), '/').$this->path($notifiable));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->event,
            'campaign_id' => $this->candidate->campaign_id,
            'campaign_title' => $this->title(),
            'candidate_id' => $this->candidate->id,
            'for_tester' => $this->forTester($notifiable),
            'reason' => $this->detail,
        ];
    }

    private function forTester(object $notifiable): bool
    {
        return $notifiable->getKey() === $this->candidate->user_id;
    }

    private function path(object $notifiable): string
    {
        return $this->forTester($notifiable)
            ? '/candidacies/'.$this->candidate->id.'/test'
            : '/dev/campaigns/'.$this->candidate->campaign_id;
    }

    private function title(): string
    {
        return $this->candidate->loadMissing('campaign')->campaign->title;
    }
}
