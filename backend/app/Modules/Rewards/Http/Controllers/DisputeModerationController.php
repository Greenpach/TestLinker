<?php

namespace App\Modules\Rewards\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Moderation\Models\AdminLog;
use App\Modules\Rewards\Actions\SettleDispute;
use App\Modules\Rewards\Enums\DisputeOutcome;
use App\Modules\Rewards\Enums\DisputeStatus;
use App\Modules\Rewards\Http\Resources\DisputeResource;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Testing\Models\TestParticipation;
use App\Support\Audit\SensitiveAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** File des litiges pour les modérateurs (permission disputes.handle). */
class DisputeModerationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('handle', Dispute::class);
        $status = $request->validate(['status' => ['nullable', Rule::in(array_column(DisputeStatus::cases(), 'value'))]])['status'] ?? 'open';

        $disputes = $this->query()->where('status', $status)
            ->when($status === 'open', fn ($q) => $q->orderBy('created_at')->orderBy('id'), fn ($q) => $q->latest('resolved_at')->latest('id'))
            ->paginate(20)->withQueryString();

        return DisputeResource::collection($disputes);
    }

    public function show(Dispute $dispute): DisputeResource
    {
        Gate::authorize('handle', Dispute::class);

        return $this->detail($dispute);
    }

    public function resolve(Request $request, Dispute $dispute, SettleDispute $settle): DisputeResource
    {
        Gate::authorize('handle', Dispute::class);
        $data = $request->validate([
            'outcome' => ['required', Rule::in(DisputeOutcome::decisions())],
            'resolution' => ['required', 'string', 'max:2000'],
        ]);
        $settle->resolve($dispute, $request->user(), DisputeOutcome::from($data['outcome']), $data['resolution']);
        AdminLog::record($request->user(), 'dispute.resolved', $dispute, ['outcome' => $data['outcome'], 'resolution' => $data['resolution']]);

        return $this->detail($dispute);
    }

    /** E-mail de test du testeur concerné, sur un litige uniquement ; chaque affichage est journalisé (§5). */
    public function testingEmail(Request $request, Dispute $dispute): JsonResponse
    {
        Gate::authorize('handle', Dispute::class);
        $candidate = $this->detail($dispute)->resource->participation()->candidate;
        SensitiveAccess::record($request->user(), 'testing_email.view_dispute', $candidate, $request->ip());

        return response()->json(['data' => ['testing_email' => $candidate->testing_email]])
            ->header('Cache-Control', 'no-store');
    }

    private function detail(Dispute $dispute): DisputeResource
    {
        $fresh = $this->query()->findOrFail($dispute->id);
        $fresh->disputable instanceof RewardRecord
            ? $fresh->disputable->participation->load('reports')
            : $fresh->disputable->load('reports');

        $resource = new DisputeResource($fresh);
        $resource->withReports = true;

        return $resource;
    }

    /** @return Builder<Dispute> */
    private function query(): Builder
    {
        $participationWith = ['candidate.user.profile', 'candidate.campaign.application.owner.profile', 'reward'];

        return Dispute::query()->with([
            'resolver.profile',
            'disputable' => fn (MorphTo $morph) => $morph->morphWith([
                TestParticipation::class => $participationWith,
                RewardRecord::class => array_map(fn ($r) => 'participation.'.$r, $participationWith),
            ]),
        ]);
    }
}
