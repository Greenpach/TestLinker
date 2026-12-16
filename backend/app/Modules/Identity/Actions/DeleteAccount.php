<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Suppression du compte (§5.1). Profil, appareils, rôles et sessions sont supprimés.
 * Les lots suivants compléteront cette action (anonymisation des candidatures et rapports, §27 / Q11).
 */
class DeleteAccount
{
    public function __invoke(User $user): void
    {
        DB::transaction(function () use ($user) {
            $avatar = $user->profile?->avatar_path;
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();

            if ($avatar) {
                DB::afterCommit(fn () => Storage::delete($avatar));
            }
        });
    }
}
