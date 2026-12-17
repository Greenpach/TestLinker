<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Actions\SyncPayment;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Notifications\BillingUpdate;
use App\Support\StatusHistory\StatusHistory;
use Illuminate\Console\Command;

/**
 * Tâche planifiée (toutes les heures) :
 * 1. revérifie les paiements en attente (au cas où une notification du prestataire se serait perdue) ;
 * 2. abandonne ceux restés sans réponse trop longtemps ;
 * 3. prévient avant la fin d'une période payée, puis marque les périodes terminées.
 */
class MaintainSubscriptions extends Command
{
    protected $signature = 'billing:maintain';

    protected $description = 'Vérifie les paiements en attente et gère la fin des abonnements';

    public function handle(SyncPayment $sync): int
    {
        $timeout = now()->subHours((int) config('billing.pending_timeout_hours'));

        Payment::query()->where('status', PaymentStatus::Pending->value)
            ->where('created_at', '>=', $timeout)->where('created_at', '<=', now()->subMinutes(10))
            ->orderBy('id')->each(fn (Payment $payment) => $sync($payment));

        Payment::query()->where('status', PaymentStatus::Pending->value)->where('created_at', '<', $timeout)
            ->update(['status' => PaymentStatus::Cancelled->value, 'failure_reason' => 'timeout', 'failed_at' => now()]);

        $reminderLimit = now()->addDays((int) config('billing.expiry_reminder_days'));
        Subscription::query()->current()->whereNull('expiry_reminded_at')->where('ends_at', '<=', $reminderLimit)
            ->with('plan', 'user')->each(function (Subscription $subscription) {
                $subscription->update(['expiry_reminded_at' => now()]);
                $subscription->user->notify(new BillingUpdate('subscription.expiring', subscription: $subscription));
            });

        Subscription::query()->where('status', SubscriptionStatus::Active->value)->where('ends_at', '<=', now())
            ->with('plan', 'user')->each(function (Subscription $subscription) {
                $subscription->update(['status' => SubscriptionStatus::Expired->value]);
                StatusHistory::create([
                    'entity_type' => 'subscription', 'entity_id' => $subscription->id,
                    'from_status' => SubscriptionStatus::Active->value, 'to_status' => SubscriptionStatus::Expired->value,
                    'actor_id' => null, 'reason' => null,
                ]);
                $subscription->user->notify(new BillingUpdate('subscription.expired', subscription: $subscription));
            });

        return self::SUCCESS;
    }
}
