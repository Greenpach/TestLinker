<?php

namespace App\Modules\Billing\Gateways;

use App\Models\User;
use App\Modules\Billing\Models\Payment;
use Illuminate\Http\Request;

/**
 * Prestataire de paiement (Q10). Le reste de l'application ne connaît que cette interface :
 * changer de prestataire revient à écrire une autre classe et à changer BILLING_GATEWAY.
 */
interface PaymentGateway
{
    /** Nom court enregistré sur les paiements (ex. « cinetpay »). */
    public function name(): string;

    /** Crée la transaction chez le prestataire et renvoie l'adresse de sa page de paiement. */
    public function createCheckout(Payment $payment, User $user, string $returnUrl, string $notifyUrl): CheckoutSession;

    /**
     * Lit une notification (webhook) du prestataire et renvoie notre référence de paiement.
     * Lève InvalidNotification si la signature est absente ou fausse.
     */
    public function referenceFromNotification(Request $request): string;

    /** Demande au prestataire le statut réel du paiement : c'est la seule source de vérité. */
    public function fetchStatus(Payment $payment): GatewayStatus;
}
