<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\RegisterMember;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use App\Modules\Identity\Http\Resources\MeResource;
use App\Modules\Moderation\Actions\LiftExpiredSanctions;
use App\Support\Settings\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Authentification par session (Sanctum SPA) : cookie HttpOnly, pas de jeton côté navigateur. */
class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterMember $register): JsonResponse
    {
        // Inscriptions fermées temporairement par l'administration (paramètre, lot 9).
        if (! Settings::get('registrations_open')) {
            throw ValidationException::withMessages(['email' => __('auth.registrations_closed')]);
        }
        $user = $register($request->validated());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new MeResource($user->load('profile', 'roles')))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request, LiftExpiredSanctions $lift): MeResource
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        /** @var User $user */
        $user = Auth::guard('web')->user();

        // Une suspension datée terminée est levée dès la connexion, sans attendre la tâche planifiée.
        if ($user->status === User::STATUS_SUSPENDED && $lift($user) > 0) {
            $user->refresh();
        }

        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => __('auth.account_'.$user->status)]);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_seen_at' => now()])->saveQuietly();

        return new MeResource($user->load('profile', 'roles'));
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
