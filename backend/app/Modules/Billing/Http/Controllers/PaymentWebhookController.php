<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\SyncPayment;
use App\Modules\Billing\Gateways\InvalidNotification;
use App\Modules\Billing\Gateways\PaymentGateway;
use App\Modules\Billing\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Notification du prestataire (webhook). Signature vérifiée, puis statut redemandé au prestataire :
 * le contenu de la notification ne suffit jamais à activer un abonnement.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, PaymentGateway $gateway, SyncPayment $sync): Response
    {
        // CinetPay teste l'adresse avec un GET : on répond simplement 200.
        if ($request->isMethod('GET')) {
            return response('', 200);
        }
        if ($provider !== $gateway->name()) {
            abort(404);
        }

        try {
            $reference = $gateway->referenceFromNotification($request);
        } catch (InvalidNotification $e) {
            Log::warning('billing.webhook_rejected', ['provider' => $provider, 'reason' => $e->getMessage(), 'ip' => $request->ip()]);

            return response('', 403);
        }

        $payment = Payment::query()->where('reference', $reference)->where('provider', $provider)->first();
        if ($payment) {
            $sync($payment);
        }

        // 200 même pour une référence inconnue : le prestataire n'a rien à réessayer.
        return response('', 200);
    }
}
