<?php

namespace App\Modules\Testing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Http\Controllers\CandidacyController;
use App\Modules\Recruitment\Http\Resources\CandidacyResource;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Actions\DeclareParticipation;
use App\Modules\Testing\Actions\SubmitReport;
use App\Modules\Testing\Http\Requests\ReportRequest;
use App\Modules\Testing\Http\Resources\InvitationResource;
use App\Modules\Testing\Http\Resources\TestReportResource;
use App\Modules\Testing\Models\TestInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Espace du testeur pour une candidature : son lien privé, le début et la fin du test, ses rapports. */
class MyTestController extends Controller
{
    /**
     * Le lien de test en vigueur. La première ouverture est enregistrée (viewed_at) : cela prouve seulement
     * que le testeur a vu la page, pas qu'il a installé l'application (§6.4).
     */
    public function link(Request $request, CampaignCandidate $candidacy): JsonResponse
    {
        Gate::authorize('own', $candidacy);
        $candidacy->loadMissing('campaign');
        $invitation = $candidacy->status === CandidateStatus::LinkSent->value
            && ! in_array($candidacy->campaign->status, [CampaignStatus::Suspended->value, CampaignStatus::Archived->value], true)
            ? $candidacy->currentInvitation()->first()
            : null;
        abort_if($invitation === null, 404);

        TestInvitation::query()->whereKey($invitation->id)->whereNull('viewed_at')->update(['viewed_at' => now()]);

        return (new InvitationResource($invitation->refresh()))->response()->header('Cache-Control', 'no-store');
    }

    public function start(Request $request, CampaignCandidate $candidacy, DeclareParticipation $declare): CandidacyResource
    {
        Gate::authorize('own', $candidacy);
        $declare->start($candidacy, $request->user());

        return $this->show($candidacy);
    }

    public function complete(Request $request, CampaignCandidate $candidacy, DeclareParticipation $declare): CandidacyResource
    {
        Gate::authorize('own', $candidacy);
        $declare->complete($candidacy, $request->user());

        return $this->show($candidacy);
    }

    public function reports(CampaignCandidate $candidacy): AnonymousResourceCollection
    {
        Gate::authorize('own', $candidacy);

        return TestReportResource::collection($candidacy->reports()->latest('test_reports.created_at')->latest('test_reports.id')->get());
    }

    public function submitReport(ReportRequest $request, CampaignCandidate $candidacy, SubmitReport $submit): JsonResponse
    {
        Gate::authorize('own', $candidacy);
        $report = $submit($candidacy, $request->user(), $request->validated());

        return (new TestReportResource($report))->response()->setStatusCode(201);
    }

    private function show(CampaignCandidate $candidacy): CandidacyResource
    {
        return new CandidacyResource($candidacy->fresh(CandidacyController::WITH));
    }
}
