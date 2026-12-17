<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Plan;
use App\Modules\Moderation\Models\AdminLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Offres (permission plans.manage) : nom, quota de campagnes actives, prix, disponibilité.
 * Un changement de prix vaut pour les prochains paiements ; les périodes déjà payées ne changent pas.
 */
class PlanAdminController extends Controller
{
    private const FIELDS = ['name_fr', 'name_en', 'max_active_campaigns', 'price_monthly', 'price_yearly', 'is_active'];

    public function index(): JsonResponse
    {
        return response()->json(['data' => Plan::query()->orderBy('sort')->get()->map(fn (Plan $plan) => $this->present($plan))]);
    }

    public function update(Request $request, Plan $plan): JsonResponse
    {
        $data = $request->validate([
            'name_fr' => ['required', 'string', 'max:60'],
            'name_en' => ['required', 'string', 'max:60'],
            'max_active_campaigns' => ['required', 'integer', 'min:1', 'max:1000'],
            // Montants entiers, multiples de 5 (exigence du prestataire pour le XOF).
            'price_monthly' => ['required', 'integer', 'min:0', 'max:10000000', 'multiple_of:5'],
            'price_yearly' => ['required', 'integer', 'min:0', 'max:100000000', 'multiple_of:5'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($plan->isFree()) {
            // L'offre gratuite reste gratuite et toujours disponible : c'est elle qui s'applique sans abonnement.
            if ((int) $data['price_monthly'] !== 0 || (int) $data['price_yearly'] !== 0 || ! $data['is_active']) {
                throw ValidationException::withMessages(['price_monthly' => __('validation.free_plan_locked')]);
            }
        } elseif ((int) $data['price_monthly'] < 100 || (int) $data['price_yearly'] < 100) {
            throw ValidationException::withMessages(['price_monthly' => __('validation.paid_plan_price')]);
        }

        $before = $plan->only(self::FIELDS);
        $plan->forceFill($data)->save();
        $after = $plan->fresh()->only(self::FIELDS);

        $changes = [];
        foreach (self::FIELDS as $field) {
            if ((string) $before[$field] !== (string) $after[$field]) {
                $changes[$field] = ['from' => $before[$field], 'to' => $after[$field]];
            }
        }
        if ($changes) {
            AdminLog::record($request->user(), 'plan.updated', $plan, ['code' => $plan->code, 'changes' => $changes]);
        }

        return response()->json(['data' => $this->present($plan->fresh())]);
    }

    /** @return array<string, mixed> */
    private function present(Plan $plan): array
    {
        return [
            'id' => $plan->id,
            'code' => $plan->code,
            'name_fr' => $plan->name_fr,
            'name_en' => $plan->name_en,
            'max_active_campaigns' => $plan->max_active_campaigns,
            'price_monthly' => (int) $plan->price_monthly,
            'price_yearly' => (int) $plan->price_yearly,
            'currency' => $plan->currency,
            'is_active' => $plan->is_active,
            'is_free' => $plan->isFree(),
        ];
    }
}
