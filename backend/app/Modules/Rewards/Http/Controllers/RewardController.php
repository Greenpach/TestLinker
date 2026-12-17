<?php

namespace App\Modules\Rewards\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Http\Controllers\CandidacyController;
use App\Modules\Recruitment\Http\Controllers\CandidateController;
use App\Modules\Recruitment\Http\Resources\CandidacyResource;
use App\Modules\Recruitment\Http\Resources\CandidateResource;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Actions\RewardActions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Déclarations sur une récompense : paiement (développeur), réception confirmée ou contestée (testeur). */
class RewardController extends Controller
{
    public function declarePaid(Request $request, Campaign $campaign, CampaignCandidate $candidate, RewardActions $rewards): CandidateResource
    {
        Gate::authorize('decide', $candidate);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
        $rewards->declarePaid($candidate, $request->user(), $note);

        return new CandidateResource($candidate->fresh(CandidateController::WITH));
    }

    public function confirmReceived(Request $request, CampaignCandidate $candidacy, RewardActions $rewards): CandidacyResource
    {
        Gate::authorize('own', $candidacy);
        $rewards->confirmReceived($candidacy, $request->user());

        return new CandidacyResource($candidacy->fresh(CandidacyController::WITH));
    }

    public function contest(Request $request, CampaignCandidate $candidacy, RewardActions $rewards): CandidacyResource
    {
        Gate::authorize('own', $candidacy);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:2000']])['reason'];
        $rewards->contest($candidacy, $request->user(), $reason);

        return new CandidacyResource($candidacy->fresh(CandidacyController::WITH));
    }
}
