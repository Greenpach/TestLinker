<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\SyncPayment;
use App\Modules\Billing\Gateways\FakeGateway;
use App\Modules\Billing\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/**
 * Page de paiement simulée (prestataire « fake »), pour essayer le parcours en local sans vrai paiement.
 * Introuvable en production ou quand un vrai prestataire est configuré.
 */
class FakeCheckoutController extends Controller
{
    public function show(Request $request, string $reference): Response
    {
        $payment = $this->payment($reference);
        $return = (string) $request->query('return');
        $link = fn (string $outcome) => URL::temporarySignedRoute('billing.fake-decide', now()->addHour(), [
            'reference' => $reference, 'outcome' => $outcome, 'return' => $return,
        ]);

        $amount = e(number_format((float) $payment->amount, 0, ',', ' ').' '.$payment->currency);
        $html = '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
            .'<title>Paiement simulé</title><body style="font-family:sans-serif;max-width:28rem;margin:3rem auto;padding:0 1rem">'
            .'<h1>Paiement simulé</h1><p>Prestataire de test : aucun argent n\'est débité.</p>'
            .'<p>Montant : <strong>'.$amount.'</strong><br>Référence : '.e($reference).'</p>'
            .'<p><a href="'.e($link('paid')).'">Payer</a> · <a href="'.e($link('refused')).'">Refuser</a></p></body></html>';

        return response($html);
    }

    public function decide(Request $request, string $reference, string $outcome, SyncPayment $sync): RedirectResponse
    {
        $payment = $this->payment($reference);
        abort_unless(in_array($outcome, ['paid', 'refused'], true), 404);

        FakeGateway::decide($reference, $outcome);
        // Comme une notification du prestataire : le statut est ensuite relu via fetchStatus.
        $sync($payment);

        $return = (string) $request->query('return');
        $frontend = rtrim((string) config('app.frontend_url'), '/');

        return redirect()->away(str_starts_with($return, $frontend.'/') ? $return : $frontend.'/billing');
    }

    private function payment(string $reference): Payment
    {
        abort_if(app()->isProduction() || config('billing.gateway') !== 'fake', 404);

        return Payment::query()->where('reference', $reference)->where('provider', 'fake')->firstOrFail();
    }
}
