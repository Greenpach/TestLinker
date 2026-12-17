<?php

use App\Modules\Catalog\Http\Controllers\ApplicationController;
use App\Modules\Catalog\Http\Controllers\CampaignController;
use App\Modules\Catalog\Http\Controllers\CategoryController;
use App\Modules\Catalog\Http\Controllers\ModerationController;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\DeviceController;
use App\Modules\Identity\Http\Controllers\EmailVerificationController;
use App\Modules\Identity\Http\Controllers\MeController;
use App\Modules\Identity\Http\Controllers\PasswordResetController;
use App\Modules\Identity\Http\Controllers\PublicProfileController;
use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Modules\Recruitment\Http\Controllers\CandidacyController;
use App\Modules\Recruitment\Http\Controllers\CandidateController;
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

        Route::get('devices', [DeviceController::class, 'index']);
        Route::post('devices', [DeviceController::class, 'store']);
        Route::put('devices/{device}', [DeviceController::class, 'update'])->whereNumber('device');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->whereNumber('device');

        // Espace développeur
        Route::get('applications', [ApplicationController::class, 'mine']);
        Route::get('campaigns', [CampaignController::class, 'mine']);

        // Mes candidatures (lot 3)
        Route::get('candidacies', [CandidacyController::class, 'index']);
        Route::post('candidacies/{candidacy}/withdraw', [CandidacyController::class, 'withdraw'])->whereNumber('candidacy');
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
        });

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
        });
    });

    // --- Public -----------------------------------------------------------
    Route::get('profiles/{username}', [PublicProfileController::class, 'show']);
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('campaigns', [CampaignController::class, 'index']);
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->whereNumber('campaign');
    Route::get('applications/{application}', [ApplicationController::class, 'show'])->whereNumber('application');
});
