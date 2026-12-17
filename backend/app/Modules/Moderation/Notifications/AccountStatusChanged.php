<?php

namespace App\Modules\Moderation\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Compte suspendu, banni ou rétabli. Par e-mail seulement : le membre sanctionné ne peut plus se connecter. */
class AccountStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $kind,
        public readonly ?string $reason = null,
        public readonly ?CarbonInterface $until = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__("notifications.account.{$this->kind}.subject"))
            ->line(__("notifications.account.{$this->kind}.body"));

        if ($this->until) {
            $mail->line(__('notifications.account.until', ['date' => $this->until->locale($notifiable->preferredLocale())->isoFormat('LL')]));
        }
        if ($this->reason) {
            $mail->line(__('notifications.account.reason', ['reason' => $this->reason]));
        }

        return $this->kind === 'reinstated'
            ? $mail->action(__('notifications.account.action'), rtrim(config('app.frontend_url'), '/').'/login')
            : $mail->line(__('notifications.account.contact'));
    }
}
