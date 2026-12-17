<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Identity\Models\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, CategorySeeder::class]);

        // Comptes de démonstration, uniquement en développement local.
        if (app()->environment('local')) {
            $admin = User::factory()->create(['email' => 'admin@testlinker.local']);
            $admin->profile->update(['username' => 'demo_admin']);
            $admin->roles()->syncWithoutDetaching(Role::where('name', Role::ADMIN)->pluck('id'));

            $moderator = User::factory()->create(['email' => 'moderateur@testlinker.local']);
            $moderator->profile->update(['username' => 'demo_moderateur']);
            $moderator->roles()->syncWithoutDetaching(Role::where('name', Role::MODERATOR)->pluck('id'));

            $member = User::factory()->create(['email' => 'membre@testlinker.local']);
            $member->profile->update(['username' => 'demo_membre']);

            $this->call(DemoCatalogSeeder::class);

            $this->command?->info('Comptes de démo : admin@testlinker.local / moderateur@testlinker.local / membre@testlinker.local — mot de passe : '.UserFactory::PASSWORD);
        }
    }
}
