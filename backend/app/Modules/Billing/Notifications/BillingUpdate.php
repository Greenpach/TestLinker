<?php

namespace App\Modules\Billing\Notifications;

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Abonnement : subscription.activated, payment.failed, subscription.expiring, subscription.expired.
 * Aucun e-mail ne contient de donnée de paiement (numéro de téléphone, carte) : seulement l'offre et les dates.
 */
class BillingUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $event,
        public readonly ?Payment $payment = null,
        public readonly ?Subscription $subscription = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $params = $this->params();

        return (new MailMessage)
            ->subject(__("notifications.{$this->event}.subject", $params))
            ->line(__("notifications.{$this->event}.body", $params))
            ->action(__('notifications.billing.action'), rtrim(config('app.frontend_url'), '/').'/billing');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->event,
            'plan' => $this->plan()?->code,
            'plan_name' => $this->plan()?->name(),
            'ends_at' => $this->subscription?->ends_at?->toIso8601ZuluString(),
            'reference' => $this->payment?->reference,
        ];
    }

    private function plan()
    {
        return $this->subscription?->plan ?? $this->payment?->plan;
    }

    private function params(): array
    {
        return [
            'plan' => $this->plan()?->name() ?? '',
            'date' => $this->subscription?->ends_at?->translatedFormat('j F Y') ?? '',
        ];
    }
}
