<?php

namespace App\Modules\Recruitment\Policies;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Auth\Access\Response;

/** Toute candidature d'un autre membre renvoie 404, jamais 403 (§5, protection IDOR). */
class CampaignCandidatePolicy
{
    /** Le candidat lui-même (retrait, consultation). */
    public function own(User $user, CampaignCandidate $candidate): Response
    {
        return $candidate->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    /** Le propriétaire de la campagne (sélectionner, refuser…). */
    public function decide(User $user, CampaignCandidate $candidate): Response
    {
        return $candidate->loadMissing('campaign')->campaign->isOwnedBy($user) ? Response::allow() : Response::denyAsNotFound();
    }
}
