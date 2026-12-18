<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\Plans;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Models\Report;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Enums\DisputeStatus;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tableau de bord de l'administration : chiffres clés et files à traiter. Les revenus sont réservés aux administrateurs. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $users = User::query()->toBase()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS new_7d', [now()->subDays(7)])
            ->selectRaw("SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) AS suspended")
            ->selectRaw("SUM(CASE WHEN status = 'banned' THEN 1 ELSE 0 END) AS banned")
            ->selectRaw('SUM(CASE WHEN last_seen_at >= ? THEN 1 ELSE 0 END) AS active_30d', [now()->subDays(30)])
            ->first();

        $running = [CampaignStatus::Published->value, CampaignStatus::RecruitmentFull->value, CampaignStatus::InProgress->value];
        $campaigns = Campaign::query()->toBase()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
        $public = collect(CampaignStatus::publicValues())->sum(fn ($s) => (int) ($campaigns[$s] ?? 0));

        $data = [
            'users' => [
                'total' => (int) $users->total,
                'new_7d' => (int) $users->new_7d,
                'suspended' => (int) $users->suspended,
                'banned' => (int) $users->banned,
                // Membres venus sur le site depuis 30 jours.
                'active_30d' => (int) $users->active_30d,
                // Propriétaires d'une campagne en cours de recrutement ou de test.
                'developers_active' => Application::query()
                    ->whereHas('campaigns', fn ($q) => $q->whereIn('status', $running))
                    ->distinct()->count('owner_id'),
                // Membres retenus sur une campagne en cours de recrutement ou de test.
                'testers_active' => CampaignCandidate::query()
                    ->whereIn('status', CandidateStatus::activeValues())
                    ->whereHas('campaign', fn ($q) => $q->whereIn('status', $running))
                    ->distinct()->count('user_id'),
            ],
            'applications' => Application::query()->count(),
            'campaigns' => [
                'pending_moderation' => (int) ($campaigns[CampaignStatus::PendingModeration->value] ?? 0),
                'public' => $public,
                'suspended' => (int) ($campaigns[CampaignStatus::Suspended->value] ?? 0),
                'in_progress' => (int) ($campaigns[CampaignStatus::InProgress->value] ?? 0),
                'completed' => (int) ($campaigns[CampaignStatus::Completed->value] ?? 0),
            ],
            // Recrutement et tests (§16.1) ; « commencés » est déclaratif.
            'recruitment' => [
                'candidacies' => CampaignCandidate::query()->count(),
                'selected' => CampaignCandidate::query()->whereNotNull('selected_at')->count(),
                'tests_started' => TestParticipation::query()->whereNotNull('started_at')->count(),
                'tests_completed' => TestParticipation::query()->where('status', ParticipationStatus::Validated->value)->count(),
            ],
            'reports_open' => Report::query()->where('status', Report::OPEN)->count(),
            'disputes_open' => Dispute::query()->where('status', DisputeStatus::Open->value)->count(),
        ];

        // Paiement désactivé (tout est gratuit) : pas de bloc abonnements ni de recettes.
        if (Plans::billingEnabled() && $request->user()->hasPermission('plans.manage')) {
            $data['billing'] = [
                'premium_active' => Subscription::query()->current()
                    ->whereHas('plan', fn ($q) => $q->where('code', '!=', Plan::FREE))
                    ->distinct()->count('user_id'),
                // Paiements confirmés par le prestataire sur 30 jours, par devise.
                'revenue_30d' => Payment::query()->toBase()
                    ->where('status', PaymentStatus::Succeeded->value)
                    ->where('confirmed_at', '>=', now()->subDays(30))
                    ->selectRaw('currency, SUM(amount) AS amount, COUNT(*) AS payments')
                    ->groupBy('currency')->orderBy('currency')->get()
                    ->map(fn ($row) => ['currency' => $row->currency, 'amount' => number_format((float) $row->amount, 2, '.', ''), 'payments' => (int) $row->payments])
                    ->values(),
            ];
        }

        return response()->json(['data' => $data]);
    }
}
