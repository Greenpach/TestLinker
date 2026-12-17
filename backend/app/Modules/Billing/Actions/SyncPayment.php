<?php

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Gateways\GatewayStatus;
use App\Modules\Billing\Gateways\GatewayUnavailable;
use App\Modules\Billing\Gateways\PaymentGateway;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Notifications\BillingUpdate;
use App\Support\StatusHistory\StatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Demande au prestataire le statut réel d'un paiement et l'applique (webhook, retour du membre, tâche planifiée).
 *
 * - Idempotent : un paiement déjà conclu n'est jamais retraité, même si le prestataire notifie plusieurs fois.
 * - Le Premium n'est activé que si le prestataire confirme ET que le montant et la devise correspondent.
 * - Repayer pendant une période en cours la prolonge à partir de sa date de fin.
 */
class SyncPayment
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    public function __invoke(Payment $payment): Payment
    {
        if ($payment->statusEnum()->isFinal() || $payment->provider !== $this->gateway->name()) {
            return $payment;
        }

        try {
            $status = $this->gateway->fetchStatus($payment);
        } catch (GatewayUnavailable $e) {
            Log::warning('billing.status_unavailable', ['payment' => $payment->id, 'error' => $e->getMessage()]);

            return $payment;
        }

        $notify = null;
        $payment = DB::transaction(function () use ($payment, $status, &$notify) {
            // Verrou : deux notifications simultanées ne peuvent pas activer deux fois la même période.
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $payment->last_checked_at = now();
            $payment->raw_event = $status->raw;

            if ($payment->statusEnum()->isFinal() || $status->status === PaymentStatus::Pending) {
                $payment->save();

                return $payment;
            }

            if ($status->status === PaymentStatus::Succeeded && ! $this->amountMatches($payment, $status)) {
                Log::error('billing.amount_mismatch', ['payment' => $payment->id, 'amount' => $status->amount, 'currency' => $status->currency]);
                $status = new GatewayStatus(PaymentStatus::Failed, reason: 'amount_mismatch', raw: $status->raw);
            }

            if ($status->status === PaymentStatus::Succeeded) {
                $subscription = $this->activate($payment);
                $payment->fill([
                    'status' => PaymentStatus::Succeeded->value,
                    'subscription_id' => $subscription->id,
                    'provider_ref' => $status->providerRef ?? $payment->provider_ref,
                    'confirmed_at' => now(),
                ])->save();
                $notify = ['subscription.activated', $subscription];
            } else {
                $payment->fill([
                    'status' => PaymentStatus::Failed->value,
                    'failure_reason' => mb_substr((string) $status->reason, 0, 100) ?: 'refused',
                    'failed_at' => now(),
                ])->save();
                $notify = ['payment.failed', null];
            }

            StatusHistory::create([
                'entity_type' => 'payment', 'entity_id' => $payment->id,
                'from_status' => PaymentStatus::Pending->value, 'to_status' => $payment->status,
                'actor_id' => null, 'reason' => $payment->failure_reason,
            ]);

            return $payment;
        });

        if ($notify) {
            $payment->user->notify(new BillingUpdate($notify[0], $payment->loadMissing('plan'), $notify[1]));
        }

        return $payment;
    }

    private function amountMatches(Payment $payment, GatewayStatus $status): bool
    {
        return $status->amount !== null
            && abs((float) $status->amount - (float) $payment->amount) < 0.01
            && strtoupper((string) $status->currency) === strtoupper($payment->currency);
    }

    private function activate(Payment $payment): Subscription
    {
        $period = $payment->periodEnum();
        $current = Subscription::query()->current()
            ->where('user_id', $payment->user_id)->where('plan_id', $payment->plan_id)
            ->lockForUpdate()->orderByDesc('ends_at')->first();

        if ($current) {
            $current->update([
                'ends_at' => $period->addTo($current->ends_at),
                'period' => $period->value,
                'expiry_reminded_at' => null,
                'provider_ref' => $payment->reference,
            ]);

            return $current;
        }

        $start = now();

        return Subscription::create([
            'user_id' => $payment->user_id,
            'plan_id' => $payment->plan_id,
            'status' => SubscriptionStatus::Active->value,
            'period' => $period->value,
            'starts_at' => $start,
            'ends_at' => $period->addTo($start),
            'renews' => false,
            'provider' => $payment->provider,
            'provider_ref' => $payment->reference,
        ]);
    }
}
