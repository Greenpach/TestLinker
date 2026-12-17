<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Actions\DeleteAccount;
use App\Modules\Identity\Http\Requests\UpdateProfileRequest;
use App\Modules\Identity\Http\Resources\MeResource;
use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class MeController extends Controller
{
    public function show(Request $request): MeResource
    {
        return new MeResource($request->user()->load('profile', 'roles'));
    }

    public function updateProfile(UpdateProfileRequest $request): MeResource
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $user->fill(array_intersect_key($data, array_flip(['country_code', 'locale'])))->save();
            $user->profile->fill(array_intersect_key($data, array_flip(['username', 'bio', 'show_country'])))->save();
        });

        return new MeResource($user->fresh()->load('profile', 'roles'));
    }

    /** Photo de profil facultative (§5.2), réencodée par ImageStore. */
    public function uploadAvatar(Request $request, ImageStore $images): MeResource
    {
        $request->validate(['avatar' => ['required', ...ImageStore::rules()]]);
        $profile = $request->user()->profile;
        $old = $profile->avatar_path;
        $profile->update(['avatar_path' => $images->store($request->file('avatar'), 'avatars', 256)]);
        $images->delete($old);

        return new MeResource($request->user()->load('profile', 'roles'));
    }

    public function deleteAvatar(Request $request, ImageStore $images): MeResource
    {
        $profile = $request->user()->profile;
        $images->delete($profile->avatar_path);
        $profile->update(['avatar_path' => null]);

        return new MeResource($request->user()->load('profile', 'roles'));
    }

    public function updatePassword(Request $request): Response
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $request->input('password')])->save();

        // Ferme les autres sessions ; la session courante reste ouverte.
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return response()->noContent();
    }

    public function destroy(Request $request, DeleteAccount $delete): Response
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $user = $request->user();
        Auth::guard('web')->logout();
        $delete($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
