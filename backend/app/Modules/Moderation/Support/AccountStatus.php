<?php

namespace App\Modules\Moderation\Support;

use App\Models\User;

/** Transitions autorisées du statut d'un compte (historisées par StatusTransitioner). */
final class AccountStatus
{
    /** @return array<string, list<string>> */
    public static function transitions(): array
    {
        return [
            User::STATUS_ACTIVE => [User::STATUS_SUSPENDED, User::STATUS_BANNED],
            User::STATUS_SUSPENDED => [User::STATUS_ACTIVE, User::STATUS_BANNED],
            User::STATUS_BANNED => [User::STATUS_ACTIVE],
        ];
    }
}
