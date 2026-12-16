<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\DeviceController;
use App\Modules\Identity\Http\Controllers\EmailVerificationController;
use App\Modules\Identity\Http\Controllers\MeController;
use App\Modules\Identity\Http\Controllers\PasswordResetController;
use App\Modules\Identity\Http\Controllers\PublicProfileController;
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
        Route::put('password', [MeController::class, 'updatePassword'])->middleware('throttle:sensitive');
        Route::delete('/', [MeController::class, 'destroy'])->middleware('throttle:sensitive');

        Route::get('devices', [DeviceController::class, 'index']);
        Route::post('devices', [DeviceController::class, 'store']);
        Route::put('devices/{device}', [DeviceController::class, 'update'])->whereNumber('device');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->whereNumber('device');
    });

    // --- Public -----------------------------------------------------------
    Route::get('profiles/{username}', [PublicProfileController::class, 'show']);
});
