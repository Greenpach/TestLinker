<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\RegisterMember;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use App\Modules\Identity\Http\Resources\MeResource;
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
        $user = $register($request->validated());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new MeResource($user->load('profile', 'roles')))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request): MeResource
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        /** @var User $user */
        $user = Auth::guard('web')->user();

        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => __('auth.account_'.$user->status)]);
        }

        $request->session()->regenerate();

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
