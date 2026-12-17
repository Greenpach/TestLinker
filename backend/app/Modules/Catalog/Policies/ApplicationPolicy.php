<?php

namespace App\Modules\Catalog\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use Illuminate\Auth\Access\Response;

/** Une ressource d'un autre membre répond 404 (et non 403) : on ne révèle pas son existence. */
class ApplicationPolicy
{
    public function update(User $user, Application $application): Response
    {
        return $application->owner_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function delete(User $user, Application $application): Response
    {
        return $this->update($user, $application);
    }
}
