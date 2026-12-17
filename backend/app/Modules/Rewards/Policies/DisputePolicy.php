<?php

namespace App\Modules\Rewards\Policies;

use App\Models\User;
use App\Modules\Rewards\Models\Dispute;
use Illuminate\Auth\Access\Response;

/** Un litige n'est visible que des deux parties et des modérateurs ; sinon 404 (§5). */
class DisputePolicy
{
    public function participate(User $user, Dispute $dispute): Response
    {
        return $dispute->involves($user) ? Response::allow() : Response::denyAsNotFound();
    }

    public function handle(User $user): bool
    {
        return $user->hasPermission('disputes.handle');
    }
}
