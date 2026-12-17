<?php

namespace App\Modules\Recruitment\Notifications;

use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Décision sur une candidature, pour le candidat : selected, rejected, deselected, restored, waitlisted.
 * L'e-mail ne contient aucune donnée privée et renvoie vers l'espace sécurisé (§13.2).
 */
class CandidacyStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly CampaignCandidate $candidate,
        public readonly string $event,
    ) {}

    /** @param iterable<CampaignCandidate> $candidates */
    public static function sendMany(iterable $candidates, string $event): void
    {
        foreach ($candidates as $candidate) {
            $candidate->loadMissing('user')->user->notify(new self($candidate, $event));
        }
    }

    public function via(object $notifiable): array
    {
        // Le passage automatique en liste d'attente (Q1) ne justifie pas un e-mail.
        return $this->event === 'waitlisted' ? ['database'] : ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->candidate->loadMissing('campaign')->campaign->title;
        $mail = (new MailMessage)
            ->subject(__("notifications.candidacy.{$this->event}.subject", ['title' => $title]))
            ->line(__("notifications.candidacy.{$this->event}.body", ['title' => $title]));

        if ($this->candidate->status_reason && in_array($this->event, ['rejected', 'deselected', 'restored'], true)) {
            $mail->line(__('notifications.campaign.reason', ['reason' => $this->candidate->status_reason]));
        }

        return $mail->action(__('notifications.candidacy.action'), rtrim(config('app.frontend_url'), '/').'/candidacies');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'candidacy.'.$this->event,
            'campaign_id' => $this->candidate->campaign_id,
            'campaign_title' => $this->candidate->loadMissing('campaign')->campaign->title,
            'candidate_id' => $this->candidate->id,
            'reason' => in_array($this->event, ['rejected', 'deselected', 'restored'], true) ? $this->candidate->status_reason : null,
        ];
    }
}
