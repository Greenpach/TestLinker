<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Moderation\Http\Resources\MemberResource;
use App\Modules\Moderation\Models\AdminLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Équipe de modération (permission roles.manage) : donner ou retirer le rôle de modérateur.
 * Le rôle d'administrateur ne se donne pas depuis l'écran : commande « php artisan admin:grant ».
 */
class StaffController extends Controller
{
    /** Rôles attribuables depuis l'administration. */
    public const GRANTABLE = [Role::MODERATOR];

    public function index(): JsonResponse
    {
        $staff = User::query()->with(['profile', 'roles'])->whereHas('roles')->orderBy('id')->get();
        $roles = Role::query()->with('permissions')->orderBy('name')->get()->map(fn (Role $role) => [
            'name' => $role->name,
            'permissions' => $role->name === Role::ADMIN ? Permission::ALL : $role->permissions->pluck('name')->sort()->values(),
            'grantable' => in_array($role->name, self::GRANTABLE, true),
        ]);

        return response()->json([
            'data' => MemberResource::collection($staff),
            'roles' => $roles,
        ]);
    }

    public function grant(Request $request, User $user): MemberResource
    {
        $role = $request->validate(['role' => ['required', Rule::in(self::GRANTABLE)]])['role'];
        if (! $user->isActive() || $user->email_verified_at === null) {
            throw ValidationException::withMessages(['role' => __('validation.staff_inactive')]);
        }

        $model = Role::query()->where('name', $role)->firstOrFail();
        if (! $user->roles()->whereKey($model->id)->exists()) {
            $user->roles()->attach($model->id, ['created_at' => now()]);
            AdminLog::record($request->user(), 'role.granted', $user, ['role' => $role]);
        }

        return new MemberResource($user->fresh(['profile', 'roles']));
    }

    public function revoke(Request $request, User $user, string $role): MemberResource
    {
        abort_unless(in_array($role, self::GRANTABLE, true), 404);
        $model = Role::query()->where('name', $role)->firstOrFail();

        if ($user->roles()->detach($model->id) > 0) {
            AdminLog::record($request->user(), 'role.revoked', $user, ['role' => $role]);
        }

        return new MemberResource($user->fresh(['profile', 'roles']));
    }
}
