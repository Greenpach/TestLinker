<?php

namespace App\Modules\Moderation\Console;

use App\Models\User;
use App\Modules\Identity\Models\Role;
use App\Modules\Moderation\Models\AdminLog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;

/**
 * Donne (ou retire avec --revoke) un rôle d'administration à un compte existant, depuis le serveur.
 * Sert à créer le premier administrateur en production : ce rôle ne se donne jamais depuis la PWA.
 */
class GrantRoleCommand extends Command
{
    protected $signature = 'admin:grant {email : adresse du compte} {role=admin : admin ou moderator} {--revoke : retirer le rôle}';

    protected $description = 'Donne ou retire un rôle d\'administration à un compte';

    public function handle(): int
    {
        $roleName = (string) $this->argument('role');
        if (! in_array($roleName, [Role::ADMIN, Role::MODERATOR], true)) {
            $this->error('Rôle inconnu : admin ou moderator.');

            return self::INVALID;
        }

        $user = User::query()->where('email', mb_strtolower((string) $this->argument('email')))->first();
        if ($user === null) {
            $this->error('Aucun compte avec cette adresse.');

            return self::FAILURE;
        }

        // Les rôles et permissions existent même si les seeders n'ont jamais été lancés.
        (new RolesAndPermissionsSeeder)->run();
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        if ($this->option('revoke')) {
            if ($roleName === Role::ADMIN && $role->users()->count() <= 1 && $user->hasRole(Role::ADMIN)) {
                $this->error('Impossible de retirer le dernier administrateur.');

                return self::FAILURE;
            }
            $user->roles()->detach($role->id);
            AdminLog::record(null, 'role.revoked', $user, ['role' => $roleName, 'via' => 'console']);
            $this->info("Rôle $roleName retiré.");

            return self::SUCCESS;
        }

        $user->roles()->syncWithoutDetaching([$role->id => ['created_at' => now()]]);
        AdminLog::record(null, 'role.granted', $user, ['role' => $roleName, 'via' => 'console']);
        $this->info("Rôle $roleName donné.");

        return self::SUCCESS;
    }
}
