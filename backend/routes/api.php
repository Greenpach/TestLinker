<?php

use App\Modules\Billing\Http\Controllers\PaymentWebhookController;
use App\Modules\Billing\Http\Controllers\PlanController;
use App\Modules\Billing\Http\Controllers\SubscriptionController;
use App\Modules\Catalog\Http\Controllers\ApplicationController;
use App\Modules\Catalog\Http\Controllers\CampaignController;
use App\Modules\Catalog\Http\Controllers\CategoryController;
use App\Modules\Catalog\Http\Controllers\ModerationController;
use App\Modules\Community\Http\Controllers\BlockController;
use App\Modules\Community\Http\Controllers\ConversationController;
use App\Modules\Community\Http\Controllers\ReportController;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\DeviceController;
use App\Modules\Identity\Http\Controllers\EmailVerificationController;
use App\Modules\Identity\Http\Controllers\LegalController;
use App\Modules\Identity\Http\Controllers\MeController;
use App\Modules\Identity\Http\Controllers\PasswordResetController;
use App\Modules\Identity\Http\Controllers\PublicProfileController;
use App\Modules\Identity\Http\Controllers\SessionController;
use App\Modules\Moderation\Http\Controllers\AuditLogController;
use App\Modules\Moderation\Http\Controllers\CategoryAdminController;
use App\Modules\Moderation\Http\Controllers\DashboardController;
use App\Modules\Moderation\Http\Controllers\MemberController;
use App\Modules\Moderation\Http\Controllers\PlanAdminController;
use App\Modules\Moderation\Http\Controllers\ReportModerationController;
use App\Modules\Moderation\Http\Controllers\SettingsController;
use App\Modules\Moderation\Http\Controllers\StaffController;
use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Modules\Recruitment\Http\Controllers\CandidacyController;
use App\Modules\Recruitment\Http\Controllers\CandidateController;
use App\Modules\Rewards\Http\Controllers\DisputeController;
use App\Modules\Rewards\Http\Controllers\DisputeModerationController;
use App\Modules\Rewards\Http\Controllers\RewardController;
use App\Modules\Testing\Http\Controllers\MyTestController;
use App\Modules\Testing\Http\Controllers\TesterManagementController;
use App\Support\Attachments\AttachmentController;
use Illuminate\Support\Facades\Route;

/*
| API REST versionnée — préfixe /api/v1 (cahier des charges §20).
| Les droits sont toujours vérifiés ici, côté serveur, jamais uniquement dans la PWA.
*/
Route::prefix('v1')->group(function () {
    // --- Authentification -------------------------------------------------
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->middleware(['guest:web', 'throttle:register']);
        Route::post('login', [AuthController::class, 'login'])->middleware(['guest:web', 'throttle:login']);
        Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
        Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password-reset');
        Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
                ->middleware(['signed:relative', 'throttle:6,1'])
                ->name('verification.verify');
            Route::post('email/verification-notification', [EmailVerificationController::class, 'resend'])
                ->middleware('throttle:verification')
                ->name('verification.send');
        });
    });

    // --- Espace personnel -------------------------------------------------
    Route::middleware(['auth:sanctum', 'active'])->prefix('me')->group(function () {
        Route::get('/', [MeController::class, 'show']);
        Route::put('profile', [MeController::class, 'updateProfile']);
        Route::post('avatar', [MeController::class, 'uploadAvatar'])->middleware('throttle:uploads');
        Route::delete('avatar', [MeController::class, 'deleteAvatar']);
        Route::put('password', [MeController::class, 'updatePassword'])->middleware('throttle:sensitive');
        Route::delete('/', [MeController::class, 'destroy'])->middleware('throttle:sensitive');

        // Sessions ouvertes (lot 9).
        Route::get('sessions', [SessionController::class, 'index']);
        Route::delete('sessions', [SessionController::class, 'destroyOthers'])->middleware('throttle:sensitive');
        Route::delete('sessions/{key}', [SessionController::class, 'destroy'])->where('key', '[a-f0-9]{32}')->middleware('throttle:sensitive');

        Route::get('devices', [DeviceController::class, 'index']);
        Route::post('devices', [DeviceController::class, 'store']);
        Route::put('devices/{device}', [DeviceController::class, 'update'])->whereNumber('device');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->whereNumber('device');

        // Espace développeur
        Route::get('applications', [ApplicationController::class, 'mine']);
        Route::get('campaigns', [CampaignController::class, 'mine']);

        // Mes candidatures (lot 3)
        Route::get('candidacies', [CandidacyController::class, 'index']);
        Route::get('candidacies/{candidacy}', [CandidacyController::class, 'show'])->whereNumber('candidacy');
        Route::post('candidacies/{candidacy}/withdraw', [CandidacyController::class, 'withdraw'])->whereNumber('candidacy');

        // Mon test (lot 4) : lien privé, début et fin déclarés, rapports.
        Route::whereNumber('candidacy')->prefix('candidacies/{candidacy}')->group(function () {
            Route::get('test-link', [MyTestController::class, 'link'])->middleware('throttle:reveal');
            Route::post('participation/start', [MyTestController::class, 'start']);
            Route::post('participation/complete', [MyTestController::class, 'complete']);
            Route::get('reports', [MyTestController::class, 'reports']);
            Route::post('reports', [MyTestController::class, 'submitReport'])->middleware('throttle:content');
            Route::post('reports/{report}/attachments', [AttachmentController::class, 'forReport'])->whereNumber('report')->middleware('throttle:uploads');

            // Ma récompense (lot 5) : réception confirmée ou contestée (ouvre un litige).
            Route::post('reward/received', [RewardController::class, 'confirmReceived']);
            Route::post('reward/contest', [RewardController::class, 'contest']);
        });

        // Messagerie et blocage (lot 5).
        Route::get('conversations', [ConversationController::class, 'index']);
        Route::get('conversations/unread-count', [ConversationController::class, 'unreadCount']);
        Route::get('blocks', [BlockController::class, 'index']);
        Route::post('blocks', [BlockController::class, 'store']);
        Route::delete('blocks/{username}', [BlockController::class, 'destroy']);

        // Mon abonnement (lot 6) : le Premium n'est activé qu'après confirmation du prestataire.
        Route::get('subscription', [SubscriptionController::class, 'show']);
        Route::post('subscription/checkout', [SubscriptionController::class, 'checkout'])->middleware(['billing', 'throttle:checkout']);
        Route::get('payments/{reference}', [SubscriptionController::class, 'payment'])->where('reference', '[A-Z0-9]{10,40}')->middleware(['billing', 'throttle:reveal']);
    });

    // --- Applications et campagnes (membre connecté) -----------------------
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('applications', [ApplicationController::class, 'store'])->middleware('throttle:content');
        Route::put('applications/{application}', [ApplicationController::class, 'update']);
        Route::post('applications/{application}/icon', [ApplicationController::class, 'uploadIcon'])->middleware('throttle:uploads');
        Route::delete('applications/{application}', [ApplicationController::class, 'destroy']);

        Route::post('campaigns', [CampaignController::class, 'store'])->middleware('throttle:content');
        Route::put('campaigns/{campaign}', [CampaignController::class, 'update']);
        Route::post('campaigns/{campaign}/publish', [CampaignController::class, 'publish']);
        Route::post('campaigns/{campaign}/withdraw', [CampaignController::class, 'withdraw']);
        Route::post('campaigns/{campaign}/close', [CampaignController::class, 'close']);
        Route::post('campaigns/{campaign}/complete', [CampaignController::class, 'complete']);
        Route::post('campaigns/{campaign}/archive', [CampaignController::class, 'archive']);

        // Recrutement (lot 3) : candidater, puis décisions du propriétaire.
        Route::post('campaigns/{campaign}/candidacies', [CandidacyController::class, 'store'])->whereNumber('campaign')->middleware('throttle:content');
        Route::get('campaigns/{campaign}/candidates', [CandidateController::class, 'index'])->whereNumber('campaign');
        Route::scopeBindings()->whereNumber(['campaign', 'candidate'])->group(function () {
            Route::post('campaigns/{campaign}/candidates/{candidate}/select', [CandidateController::class, 'select']);
            Route::post('campaigns/{campaign}/candidates/{candidate}/reject', [CandidateController::class, 'reject']);
            Route::post('campaigns/{campaign}/candidates/{candidate}/deselect', [CandidateController::class, 'deselect']);
            Route::post('campaigns/{campaign}/candidates/{candidate}/restore', [CandidateController::class, 'restore']);

            // Liens de test et participations (lot 4).
            Route::prefix('campaigns/{campaign}/candidates/{candidate}')->group(function () {
                Route::get('testing-email', [TesterManagementController::class, 'testingEmail'])->middleware('throttle:reveal');
                Route::post('console-added', [TesterManagementController::class, 'consoleAdded']);
                Route::post('test-link', [TesterManagementController::class, 'sendLink'])->middleware('throttle:content');
                Route::get('test-links', [TesterManagementController::class, 'links']);
                Route::get('reports', [TesterManagementController::class, 'reports']);
                Route::post('reports/{report}/reply', [TesterManagementController::class, 'replyReport'])->whereNumber('report');
                Route::post('participation/validate', [TesterManagementController::class, 'validateParticipation']);
                Route::post('participation/contest', [TesterManagementController::class, 'contestParticipation']);
                Route::post('participation/request-details', [TesterManagementController::class, 'requestClarification'])->middleware('throttle:content');

                // Récompense (lot 5) : le développeur déclare l'avoir payée, hors de la plateforme.
                Route::post('reward/paid', [RewardController::class, 'declarePaid']);
                Route::post('reward/proof', [AttachmentController::class, 'forReward'])->middleware('throttle:uploads');
            });
        });

        // Messagerie (lot 5) : entre un développeur et les candidats de ses campagnes (Q9).
        Route::post('conversations', [ConversationController::class, 'open']);
        Route::get('conversations/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation');
        Route::post('conversations/{conversation}/messages', [ConversationController::class, 'send'])->whereNumber('conversation')->middleware('throttle:messages');

        // Litiges : les deux parties (lot 5).
        Route::post('disputes/{dispute}/respond', [DisputeController::class, 'respond'])->whereNumber('dispute');
        Route::post('disputes/{dispute}/withdraw', [DisputeController::class, 'withdraw'])->whereNumber('dispute');
        Route::post('disputes/{dispute}/attachments', [AttachmentController::class, 'forDispute'])->whereNumber('dispute')->middleware('throttle:uploads');

        // Pièces jointes (lot 9) : téléchargement réservé aux parties concernées et aux modérateurs des litiges.
        Route::get('attachments/{attachment}', [AttachmentController::class, 'download'])->whereNumber('attachment');

        // Signalements (lot 5) ; traités par les modérateurs dans /admin/reports (lot 7).
        Route::post('reports', [ReportController::class, 'store'])->middleware('throttle:content');

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::patch('notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::patch('notifications/{id}/read', [NotificationController::class, 'markRead'])->whereUuid('id');

        // Modération (permission campaigns.moderate)
        Route::prefix('moderation')->group(function () {
            Route::get('campaigns', [ModerationController::class, 'index']);
            Route::post('campaigns/{campaign}/approve', [ModerationController::class, 'approve']);
            Route::post('campaigns/{campaign}/request-changes', [ModerationController::class, 'requestChanges']);
            Route::post('campaigns/{campaign}/suspend', [ModerationController::class, 'suspend']);
            Route::post('campaigns/{campaign}/reinstate', [ModerationController::class, 'reinstate']);

            // Litiges (permission disputes.handle), lot 5.
            Route::whereNumber('dispute')->group(function () {
                Route::get('disputes', [DisputeModerationController::class, 'index']);
                Route::get('disputes/{dispute}', [DisputeModerationController::class, 'show']);
                Route::post('disputes/{dispute}/resolve', [DisputeModerationController::class, 'resolve']);
                Route::get('disputes/{dispute}/testing-email', [DisputeModerationController::class, 'testingEmail'])->middleware('throttle:reveal');
            });
        });
    });

    // --- Administration (lot 7) -------------------------------------------
    // Toutes ces routes exigent un rôle d'administration ; chacune vérifie en plus sa permission.
    Route::middleware(['auth:sanctum', 'active', 'permission', 'throttle:admin'])->prefix('admin')->group(function () {
        Route::get('dashboard', DashboardController::class);

        Route::middleware('permission:users.view')->group(function () {
            Route::get('users', [MemberController::class, 'index']);
            Route::get('users/{user}', [MemberController::class, 'show'])->whereNumber('user');
        });
        Route::middleware('permission:users.suspend')->whereNumber('user')->group(function () {
            Route::post('users/{user}/suspend', [MemberController::class, 'suspend']);
            Route::post('users/{user}/ban', [MemberController::class, 'ban']);
            Route::post('users/{user}/reinstate', [MemberController::class, 'reinstate']);
        });

        Route::middleware('permission:reports.handle')->whereNumber('report')->group(function () {
            Route::get('reports', [ReportModerationController::class, 'index']);
            Route::get('reports/{report}', [ReportModerationController::class, 'show']);
            Route::post('reports/{report}/resolve', [ReportModerationController::class, 'resolve']);
            Route::post('reports/{report}/dismiss', [ReportModerationController::class, 'dismiss']);
        });

        Route::middleware('permission:roles.manage')->whereNumber('user')->group(function () {
            Route::get('staff', [StaffController::class, 'index']);
            Route::post('users/{user}/roles', [StaffController::class, 'grant']);
            Route::delete('users/{user}/roles/{role}', [StaffController::class, 'revoke'])->where('role', '[a-z_]+');
        });

        Route::middleware('permission:plans.manage')->group(function () {
            Route::get('plans', [PlanAdminController::class, 'index']);
            Route::put('plans/{plan}', [PlanAdminController::class, 'update'])->whereNumber('plan');
        });

        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');

        // Lot 9 : catégories et paramètres.
        Route::middleware('permission:categories.manage')->whereNumber('category')->group(function () {
            Route::get('categories', [CategoryAdminController::class, 'index']);
            Route::post('categories', [CategoryAdminController::class, 'store']);
            Route::put('categories/{category}', [CategoryAdminController::class, 'update']);
            Route::delete('categories/{category}', [CategoryAdminController::class, 'destroy']);
        });
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('settings', [SettingsController::class, 'show']);
            Route::put('settings', [SettingsController::class, 'update']);
        });
    });

    // --- Public -----------------------------------------------------------
    Route::get('plans', [PlanController::class, 'index'])->middleware('billing');
    // Notifications du prestataire de paiement (sans session ; signature vérifiée par le prestataire choisi).
    Route::match(['get', 'post'], 'billing/webhooks/{provider}', PaymentWebhookController::class)
        ->where('provider', '[a-z]+')->middleware(['billing', 'throttle:webhooks'])->name('billing.webhook');
    Route::get('profiles/{username}', [PublicProfileController::class, 'show']);
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('legal/{page}', [LegalController::class, 'show'])->whereIn('page', ['terms', 'privacy']);
    Route::get('campaigns', [CampaignController::class, 'index']);
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->whereNumber('campaign');
    Route::get('applications/{application}', [ApplicationController::class, 'show'])->whereNumber('application');
});
