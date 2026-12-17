<?php

namespace App\Modules\Recruitment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Actions\DecideCandidacy;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Http\Resources\CandidateResource;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Côté développeur : liste des candidats d'une campagne et décisions. */
class CandidateController extends Controller
{
    public const WITH = ['user.profile', 'device', 'currentInvitation', 'participation.reward.latestDispute', 'participation.latestDispute'];

    public function index(Request $request, Campaign $campaign): AnonymousResourceCollection
    {
        Gate::authorize('manage', $campaign);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([...CandidateStatus::values(), 'active'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $candidates = $campaign->candidates()->with(self::WITH)
            ->when($filters['status'] ?? null, fn ($q, $s) => $s === 'active'
                ? $q->active()
                : $q->where('status', $s))
            ->orderBy('queue_position')
            ->paginate(50)->withQueryString();

        return CandidateResource::collection($candidates)->additional(['meta' => [
            'capacity' => $campaign->capacity,
            'active' => $campaign->candidates()->active()->count(),
        ]]);
    }

    public function select(Request $request, Campaign $campaign, CampaignCandidate $candidate, DecideCandidacy $decide): CandidateResource
    {
        Gate::authorize('decide', $candidate);

        return $this->show($decide->select($candidate, $request->user()));
    }

    public function reject(Request $request, Campaign $campaign, CampaignCandidate $candidate, DecideCandidacy $decide): CandidateResource
    {
        Gate::authorize('decide', $candidate);

        return $this->show($decide->reject($candidate, $request->user(), $this->reason($request, required: false)));
    }

    public function deselect(Request $request, Campaign $campaign, CampaignCandidate $candidate, DecideCandidacy $decide): CandidateResource
    {
        Gate::authorize('decide', $candidate);

        return $this->show($decide->deselect($candidate, $request->user(), $this->reason($request)));
    }

    public function restore(Request $request, Campaign $campaign, CampaignCandidate $candidate, DecideCandidacy $decide): CandidateResource
    {
        Gate::authorize('decide', $candidate);

        return $this->show($decide->restore($candidate, $request->user(), $this->reason($request)));
    }

    private function reason(Request $request, bool $required = true): ?string
    {
        return $request->validate(['reason' => [$required ? 'required' : 'nullable', 'string', 'max:2000']])['reason'] ?? null;
    }

    private function show(CampaignCandidate $candidate): CandidateResource
    {
        return new CandidateResource($candidate->fresh(self::WITH));
    }
}
