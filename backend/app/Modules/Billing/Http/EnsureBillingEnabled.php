<?php

namespace App\Modules\Billing\Http;

use App\Modules\Billing\Support\Plans;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Paiement désactivé (tout est gratuit) : les routes d'offres et de paiement répondent 404. */
class EnsureBillingEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Plans::billingEnabled(), 404);

        return $next($request);
    }
}
