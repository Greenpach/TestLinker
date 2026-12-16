<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Identity\Models\Device;
use App\Modules\Identity\Models\Profile;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Détecte en développement les accès paresseux (N+1) et les attributs inexistants.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Noms stables dans les tables polymorphes (status_histories, signalements…).
        Relation::enforceMorphMap([
            'user' => User::class,
            'profile' => Profile::class,
            'device' => Device::class,
        ]);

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
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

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
        RateLimiter::for('sensitive', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()));
    }
}
