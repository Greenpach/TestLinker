<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use Illuminate\Database\Seeder;

/** Idempotent : peut être relancé sans créer de doublons. */
class RolesAndPermissionsSeeder extends Seeder
{
    /** Permissions accordées aux modérateurs : uniquement celles nécessaires (§4.5). */
    public const MODERATOR_PERMISSIONS = ['campaigns.moderate', 'reports.handle', 'users.view', 'disputes.handle'];

    public function run(): void
    {
        foreach (Permission::ALL as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        Role::firstOrCreate(['name' => Role::ADMIN]);
        $moderator = Role::firstOrCreate(['name' => Role::MODERATOR]);
        $moderator->permissions()->sync(Permission::whereIn('name', self::MODERATOR_PERMISSIONS)->pluck('id'));
    }
}
