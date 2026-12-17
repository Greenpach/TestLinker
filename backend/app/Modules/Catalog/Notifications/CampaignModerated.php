<?php

namespace App\Modules\Catalog\Notifications;

use App\Modules\Catalog\Models\Campaign;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Décision de modération : publiée, modifications demandées, suspendue ou rétablie. */
class CampaignModerated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Campaign $campaign,
        public readonly string $from,
        public readonly string $to,
        public readonly ?string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function key(): string
    {
        return match (true) {
            $this->to === 'published' && $this->from === 'suspended' => 'reinstated',
            $this->to === 'published' => 'approved',
            $this->to === 'draft' => 'changes_requested',
            $this->to === 'suspended' => 'suspended',
            default => 'status_changed',
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        $key = $this->key();
        $mail = (new MailMessage)
            ->subject(__("notifications.campaign.$key.subject", ['title' => $this->campaign->title]))
            ->line(__("notifications.campaign.$key.body", ['title' => $this->campaign->title]));

        if ($this->reason) {
            $mail->line(__('notifications.campaign.reason', ['reason' => $this->reason]));
        }

        // Lien vers l'espace sécurisé de la PWA, jamais de données privées dans l'e-mail (§13.2).
        return $mail->action(__('notifications.campaign.action'), rtrim(config('app.frontend_url'), '/').'/dev/campaigns/'.$this->campaign->id);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'campaign.'.$this->key(),
            'campaign_id' => $this->campaign->id,
            'campaign_title' => $this->campaign->title,
            'reason' => $this->reason,
        ];
    }
}
