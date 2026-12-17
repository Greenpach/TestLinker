<?php

namespace App\Modules\Testing\Actions;

use App\Models\User;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Notifications\TesterUpdate;
use App\Modules\Testing\Support\TestingAction;

/**
 * Le développeur déclare avoir ajouté le testeur dans sa console (Google Play, TestFlight ou son système) :
 * selected → console_added (§6.4). Déclaratif : TestLinker ne le vérifie pas.
 */
class ConfirmConsoleAdded extends TestingAction
{
    public function __invoke(CampaignCandidate $candidate, User $actor): CampaignCandidate
    {
        $candidate = $this->locked($candidate, $actor, function (CampaignCandidate $c, $campaign) use ($actor) {
            $this->requireTestingOpen($campaign);
            $this->requireStatus($c->status, [CandidateStatus::Selected->value]);
            $c->forceFill(['console_added_at' => now()]);

            return $this->ledger->transition($c, CandidateStatus::ConsoleAdded, $actor);
        });

        $candidate->loadMissing('user')->user->notify(new TesterUpdate($candidate, 'console_added'));

        return $candidate;
    }
}
