<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\StartCheckout;
use App\Modules\Billing\Actions\SyncPayment;
use App\Modules\Billing\Enums\BillingPeriod;
use App\Modules\Billing\Http\Resources\PaymentResource;
use App\Modules\Billing\Http\Resources\PlanResource;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Support\Plans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Mon abonnement : offre en vigueur, quota, paiements. */
class SubscriptionController extends Controller
{
    public function show(Request $request, Plans $plans): JsonResponse
    {
        $user = $request->user();
        $subscription = $plans->currentSubscription($user);
        $plan = $plans->effectivePlan($user);

        return response()->json(['data' => [
            'billing_enabled' => Plans::billingEnabled(),
            'plan' => $plan ? new PlanResource($plan) : null,
            'subscription' => $subscription ? [
                'period' => $subscription->period,
                'starts_at' => $subscription->starts_at->toIso8601ZuluString(),
                'ends_at' => $subscription->ends_at->toIso8601ZuluString(),
                'renews' => $subscription->renews,
            ] : null,
            'usage' => [
                'active_campaigns' => $plans->activeCampaigns($user),
                'max_active_campaigns' => $plans->maxActiveCampaigns($user),
            ],
            'payments' => PaymentResource::collection(
                Payment::query()->where('user_id', $user->id)->with('plan')->latest('id')->limit(20)->get()
            ),
        ]]);
    }

    public function checkout(Request $request, StartCheckout $start): JsonResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'string', Rule::exists('plans', 'code')->where('is_active', true)],
            'period' => ['required', Rule::in(BillingPeriod::values())],
        ]);

        $result = $start(
            $request->user(),
            Plan::query()->where('code', $data['plan'])->firstOrFail(),
            BillingPeriod::from($data['period']),
        );

        return response()->json(['data' => [
            'payment' => new PaymentResource($result['payment']->load('plan')),
            'checkout_url' => $result['checkout_url'],
        ]], 201);
    }

    /** Retour de la page de paiement : on redemande le statut au prestataire, sans croire le navigateur. */
    public function payment(Request $request, string $reference, SyncPayment $sync): PaymentResource
    {
        // 404 pour le paiement d'un autre membre (§5, IDOR).
        $payment = Payment::query()->where('user_id', $request->user()->id)->where('reference', $reference)->firstOrFail();

        return new PaymentResource($sync($payment)->load('plan'));
    }
}
