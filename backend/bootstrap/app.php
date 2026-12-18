<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Modules\Billing\Console\MaintainSubscriptions;
use App\Modules\Billing\Http\EnsureBillingEnabled;
use App\Modules\Catalog\Console\AnonymizeExpiredCampaignsCommand;
use App\Modules\Moderation\Console\GrantRoleCommand;
use App\Modules\Moderation\Console\LiftExpiredSanctionsCommand;
use App\Modules\Testing\Console\RemindInactiveTestersCommand;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Commandes rangées dans les modules (lot 6).
    ->withCommands([
        MaintainSubscriptions::class,
        LiftExpiredSanctionsCommand::class,
        GrantRoleCommand::class,
        AnonymizeExpiredCampaignsCommand::class,
        RemindInactiveTestersCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        // Sanctum SPA : sessions + CSRF pour les requêtes venant de la PWA.
        $middleware->statefulApi();
        $middleware->append(SecurityHeaders::class);
        $middleware->prependToGroup('api', SetLocale::class);
        $middleware->alias(['active' => EnsureAccountIsActive::class, 'permission' => RequirePermission::class, 'billing' => EnsureBillingEnabled::class]);
        // Les permissions de l'administration sont vérifiées avant de chercher la ressource :
        // un membre reçoit 403 sans apprendre si l'identifiant existe.
        $middleware->prependToPriorityList(SubstituteBindings::class, RequirePermission::class);
        // Derrière Cloudflare / Nginx : l'IP réelle vient des en-têtes du proxy.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '127.0.0.1'));
        // Un invité qui appelle une route protégée reçoit 401 (pas de redirection).
        $middleware->redirectGuestsTo(fn (Request $request) => $request->expectsJson() || $request->is('api/*') ? null : route('login'));
        $middleware->redirectUsersTo(fn () => rtrim(config('app.frontend_url'), '/').'/account');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Ne jamais journaliser les mots de passe ni les données sensibles.
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'testing_email', 'test_url']);
    })->create();
