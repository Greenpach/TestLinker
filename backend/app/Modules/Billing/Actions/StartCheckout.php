<?php

namespace App\Modules\Billing\Actions;

use App\Models\User;
use App\Modules\Billing\Enums\BillingPeriod;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Gateways\GatewayUnavailable;
use App\Modules\Billing\Gateways\PaymentGateway;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Support\Plans;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Prépare le paiement d'une période (mois ou année) et renvoie la page de paiement du prestataire.
 * Rien n'est activé ici : seul SyncPayment, après vérification auprès du prestataire, active le Premium.
 */
class StartCheckout
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly Plans $plans,
    ) {}

    public function __invoke(User $user, Plan $plan, BillingPeriod $period): array
    {
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['plan' => __('validation.billing.email_not_verified')]);
        }
        if ($plan->isFree() || ! $plan->is_active || (float) $plan->price($period) <= 0) {
            throw ValidationException::withMessages(['plan' => __('validation.billing.plan_unavailable')]);
        }

        // Une seule offre payante à la fois : on peut prolonger la sienne, pas en cumuler deux.
        $current = $this->plans->currentSubscription($user);
        if ($current && $current->plan_id !== $plan->id) {
            throw ValidationException::withMessages(['plan' => __('validation.billing.other_plan_active')]);
        }

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'period' => $period->value,
            'amount' => $plan->price($period),
            'currency' => $plan->currency,
            'status' => PaymentStatus::Pending->value,
            'provider' => $this->gateway->name(),
            // Lettres et chiffres seulement : accepté par tous les prestataires comme identifiant de transaction.
            'reference' => 'TL'.Str::upper((string) Str::ulid()),
        ]);

        $frontend = rtrim((string) config('app.frontend_url'), '/');
        try {
            $session = $this->gateway->createCheckout(
                $payment->setRelation('plan', $plan),
                $user,
                $frontend.'/billing/return?reference='.$payment->reference,
                route('billing.webhook', ['provider' => $this->gateway->name()]),
            );
        } catch (GatewayUnavailable $e) {
            Log::warning('billing.checkout_failed', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            $payment->update(['status' => PaymentStatus::Failed->value, 'failure_reason' => 'gateway_unavailable', 'failed_at' => now()]);

            throw ValidationException::withMessages(['plan' => __('validation.billing.gateway_unavailable')]);
        }

        $payment->update(['provider_ref' => $session->providerRef]);

        return ['payment' => $payment, 'checkout_url' => $session->url];
    }
}
