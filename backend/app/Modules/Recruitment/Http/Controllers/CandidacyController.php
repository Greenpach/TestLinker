<?php

namespace App\Modules\Recruitment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Actions\ApplyToCampaign;
use App\Modules\Recruitment\Actions\WithdrawCandidacy;
use App\Modules\Recruitment\Http\Requests\ApplyRequest;
use App\Modules\Recruitment\Http\Resources\CandidacyResource;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Côté candidat : candidater, suivre et retirer ses candidatures. */
class CandidacyController extends Controller
{
    public const WITH = ['campaign.application', 'campaign.platforms', 'device', 'currentInvitation', 'participation.reward.latestDispute', 'participation.latestDispute'];

    public function store(ApplyRequest $request, Campaign $campaign, ApplyToCampaign $apply): JsonResponse
    {
        // Une campagne non publique n'existe pas pour le membre (404).
        Gate::authorize('view', $campaign);
        $candidate = $apply($campaign, $request->user(), $request->validated('testing_email'), $request->validated('device_id'));

        return (new CandidacyResource($candidate->fresh(self::WITH)))->response()->setStatusCode(201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $candidacies = CampaignCandidate::query()->with(self::WITH)
            ->where('user_id', $request->user()->id)
            ->latest('applied_at')->latest('id')->paginate(20);

        return CandidacyResource::collection($candidacies);
    }

    public function show(CampaignCandidate $candidacy): CandidacyResource
    {
        Gate::authorize('own', $candidacy);

        return new CandidacyResource($candidacy->load(self::WITH));
    }

    public function withdraw(Request $request, CampaignCandidate $candidacy, WithdrawCandidacy $withdraw): CandidacyResource
    {
        Gate::authorize('own', $candidacy);
        $withdraw($candidacy, $request->user());

        return new CandidacyResource($candidacy->fresh(self::WITH));
    }
}
