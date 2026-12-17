<?php

namespace App\Modules\Billing\Gateways;

use App\Models\User;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

/**
 * Prestataire simulé, pour le développement local et les tests uniquement (refusé en production).
 * Sa « page de paiement » propose « Payer » ou « Refuser » ; le résultat est gardé en cache,
 * puis relu par fetchStatus comme on le ferait auprès d'un vrai prestataire.
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function createCheckout(Payment $payment, User $user, string $returnUrl, string $notifyUrl): CheckoutSession
    {
        $url = URL::temporarySignedRoute('billing.fake-checkout', now()->addHour(), [
            'reference' => $payment->reference,
            'return' => $returnUrl,
        ]);

        return new CheckoutSession($url, 'FAKE-'.$payment->reference);
    }

    public function referenceFromNotification(Request $request): string
    {
        $reference = (string) $request->input('reference', '');
        $expected = hash_hmac('sha256', $reference, (string) config('app.key'));
        if ($reference === '' || ! hash_equals($expected, (string) $request->header('x-signature', ''))) {
            throw new InvalidNotification('bad signature');
        }

        return $reference;
    }

    public function fetchStatus(Payment $payment): GatewayStatus
    {
        $outcome = self::outcome($payment->reference);

        return match ($outcome) {
            'paid' => new GatewayStatus(PaymentStatus::Succeeded, $payment->amount, $payment->currency, 'FAKE-'.$payment->reference, raw: ['outcome' => 'paid']),
            'refused' => new GatewayStatus(PaymentStatus::Failed, reason: 'refused', raw: ['outcome' => 'refused']),
            default => new GatewayStatus(PaymentStatus::Pending, raw: ['outcome' => 'waiting']),
        };
    }

    /** Enregistre la réponse simulée du client (« paid » ou « refused »). */
    public static function decide(string $reference, string $outcome): void
    {
        Cache::put('fake-gateway:'.$reference, $outcome, now()->addDay());
    }

    public static function outcome(string $reference): ?string
    {
        return Cache::get('fake-gateway:'.$reference);
    }
}
