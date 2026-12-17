<?php

namespace App\Modules\Catalog\Policies;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use Illuminate\Auth\Access\Response;

class CampaignPolicy
{
    /** Visible si publique, ou par son propriétaire, ou par un modérateur. */
    public function view(?User $user, Campaign $campaign): Response
    {
        if (in_array($campaign->status, CampaignStatus::publicValues(), true)
            || $campaign->isOwnedBy($user)
            || $user?->hasPermission('campaigns.moderate')) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /** Actions du propriétaire (modifier, soumettre, fermer, terminer, archiver). */
    public function manage(User $user, Campaign $campaign): Response
    {
        return $campaign->isOwnedBy($user) ? Response::allow() : Response::denyAsNotFound();
    }

    public function moderate(User $user): bool
    {
        return $user->hasPermission('campaigns.moderate');
    }
}
