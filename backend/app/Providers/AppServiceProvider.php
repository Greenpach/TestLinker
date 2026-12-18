<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Billing\Gateways\CinetPayGateway;
use App\Modules\Billing\Gateways\FakeGateway;
use App\Modules\Billing\Gateways\PaymentGateway;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Policies\ApplicationPolicy;
use App\Modules\Catalog\Policies\CampaignPolicy;
use App\Modules\Community\Models\Conversation;
use App\Modules\Community\Models\Message;
use App\Modules\Community\Models\Report;
use App\Modules\Community\Policies\ConversationPolicy;
use App\Modules\Identity\Models\Device;
use App\Modules\Identity\Models\Profile;
use App\Modules\Moderation\Models\Sanction;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Policies\CampaignCandidatePolicy;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Rewards\Policies\DisputePolicy;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Models\TestReport;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Prestataire de paiement (Q10) : choisi par BILLING_GATEWAY. Le prestataire simulé est refusé en production.
        $this->app->singleton(PaymentGateway::class, function ($app) {
            return match (config('billing.gateway')) {
                'cinetpay' => new CinetPayGateway(config('billing.cinetpay')),
                'fake' => $app->isProduction()
                    ? throw new \LogicException('BILLING_GATEWAY=fake is not allowed in production.')
                    : new FakeGateway,
                default => throw new \LogicException('Unknown BILLING_GATEWAY.'),
            };
        });
    }

    public function boot(): void
    {
        // Détecte en développement les accès paresseux (N+1) et les attributs inexistants.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Noms stables dans les tables polymorphes (status_histories, signalements…).
        Relation::enforceMorphMap([
            'user' => User::class,
            'profile' => Profile::class,
            'device' => Device::class,
            'application' => Application::class,
            'campaign' => Campaign::class,
            'campaign_candidate' => CampaignCandidate::class,
            'test_participation' => TestParticipation::class,
            'reward_record' => RewardRecord::class,
            'dispute' => Dispute::class,
            'conversation' => Conversation::class,
            'message' => Message::class,
            'subscription' => Subscription::class,
            'payment' => Payment::class,
            'plan' => Plan::class,
            'report' => Report::class,
            'sanction' => Sanction::class,
            'category' => Category::class,
            'test_report' => TestReport::class,
        ]);

        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Campaign::class, CampaignPolicy::class);
        Gate::policy(CampaignCandidate::class, CampaignCandidatePolicy::class);
        Gate::policy(Dispute::class, DisputePolicy::class);
        Gate::policy(Conversation::class, ConversationPolicy::class);

        Password::defaults(function () {
            $rule = Password::min(10)->max(128);

            // Vérifie les mots de passe divulgués (Have I Been Pwned) en production uniquement.
            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        $this->configureRateLimiting();
    }

    /** Limitation des requêtes (§5.1, §21). */
    private function configureRateLimiting(): void
    {
        // Réglable (API_RATE_LIMIT) : à relever le temps d'un test de charge lancé depuis une seule adresse IP.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute((int) config('app.api_rate_limit'))->by($request->user()?->id ?: $request->ip()));

        // 5 essais par minute pour un couple adresse + IP, 20 par minute pour une IP.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(3)->by(mb_strtolower((string) $request->input('email'))),
            Limit::perMinute(10)->by($request->ip()),
        ]);
        RateLimiter::for('verification', fn (Request $request) => Limit::perMinute(2)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        // Création de fiches (applications, campagnes) : assez large pour corriger un formulaire refusé.
        RateLimiter::for('content', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        // Affichage des données privées (e-mail de test, lien de test) : journalisé, donc limité.
        RateLimiter::for('reveal', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        // Messagerie : assez pour une conversation normale, trop peu pour du spam.
        RateLimiter::for('messages', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        // Paiements : quelques essais par heure ; notifications du prestataire limitées par IP.
        RateLimiter::for('checkout', fn (Request $request) => Limit::perHour(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        // Décisions de l'administration : larges pour traiter une file, mais bornées.
        RateLimiter::for('admin', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('sensitive', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()));
    }
}
