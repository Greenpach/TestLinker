<?php

namespace App\Modules\Testing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Http\Controllers\CandidateController;
use App\Modules\Recruitment\Http\Resources\CandidateResource;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Actions\ConfirmConsoleAdded;
use App\Modules\Testing\Actions\ReplyToReport;
use App\Modules\Testing\Actions\RequestClarification;
use App\Modules\Testing\Actions\ReviewParticipation;
use App\Modules\Testing\Actions\SendTestLink;
use App\Modules\Testing\Http\Resources\InvitationResource;
use App\Modules\Testing\Http\Resources\TestReportResource;
use App\Modules\Testing\Models\TestReport;
use App\Support\Audit\SensitiveAccess;
use App\Support\Validation\SafeTestUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Côté développeur, pour un testeur sélectionné (§6.4) : e-mail de test (affichage journalisé),
 * ajout dans la console, envoi du lien, rapports, validation ou contestation.
 * Toutes les routes : propriétaire de la campagne uniquement, sinon 404.
 */
class TesterManagementController extends Controller
{
    /** Affiche l'e-mail de test d'un candidat sélectionné. Chaque affichage est journalisé. */
    public function testingEmail(Request $request, Campaign $campaign, CampaignCandidate $candidate): JsonResponse
    {
        Gate::authorize('decide', $candidate);
        if (! $candidate->statusEnum()->isActive()) {
            throw ValidationException::withMessages(['candidate' => __('validation.testing_email_hidden')]);
        }
        SensitiveAccess::record($request->user(), 'testing_email.view', $candidate, $request->ip());

        return response()->json(['data' => ['testing_email' => $candidate->testing_email]])
            ->header('Cache-Control', 'no-store');
    }

    public function consoleAdded(Request $request, Campaign $campaign, CampaignCandidate $candidate, ConfirmConsoleAdded $confirm): CandidateResource
    {
        Gate::authorize('decide', $candidate);

        return $this->show($confirm($candidate, $request->user()));
    }

    public function sendLink(Request $request, Campaign $campaign, CampaignCandidate $candidate, SendTestLink $send): CandidateResource
    {
        Gate::authorize('decide', $candidate);
        $data = $request->validate([
            'test_url' => ['required', 'string', 'max:'.SafeTestUrl::MAX, new SafeTestUrl],
            'instructions' => ['nullable', 'string', 'max:5000'],
        ]);

        return $this->show($send($candidate, $request->user(), $data['test_url'], $data['instructions'] ?? null));
    }

    /** Historique des liens envoyés à ce testeur, le plus récent d'abord. */
    public function links(Campaign $campaign, CampaignCandidate $candidate): AnonymousResourceCollection
    {
        Gate::authorize('decide', $candidate);

        return InvitationResource::collection($candidate->invitations()->get())
            ->additional(['meta' => ['candidate_status' => $candidate->status]]);
    }

    public function reports(Campaign $campaign, CampaignCandidate $candidate): AnonymousResourceCollection
    {
        Gate::authorize('decide', $candidate);

        return TestReportResource::collection($candidate->reports()->latest('test_reports.created_at')->latest('test_reports.id')->get());
    }

    public function replyReport(Request $request, Campaign $campaign, CampaignCandidate $candidate, TestReport $report, ReplyToReport $reply): TestReportResource
    {
        Gate::authorize('decide', $candidate);
        $text = $request->validate(['reply' => ['nullable', 'string', 'max:2000']])['reply'] ?? null;

        return new TestReportResource($reply($candidate, $report, $text));
    }

    public function validateParticipation(Request $request, Campaign $campaign, CampaignCandidate $candidate, ReviewParticipation $review): CandidateResource
    {
        Gate::authorize('decide', $candidate);
        $review->validate($candidate, $request->user());

        return $this->show($candidate);
    }

    public function contestParticipation(Request $request, Campaign $campaign, CampaignCandidate $candidate, ReviewParticipation $review): CandidateResource
    {
        Gate::authorize('decide', $candidate);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:2000']])['reason'];
        $review->contest($candidate, $request->user(), $reason);

        return $this->show($candidate);
    }

    public function requestClarification(Request $request, Campaign $campaign, CampaignCandidate $candidate, RequestClarification $ask): CandidateResource
    {
        Gate::authorize('decide', $candidate);
        $message = $request->validate(['message' => ['required', 'string', 'max:2000']])['message'];
        $ask($candidate, $request->user(), $message);

        return $this->show($candidate);
    }

    private function show(CampaignCandidate $candidate): CandidateResource
    {
        return new CandidateResource($candidate->fresh(CandidateController::WITH));
    }
}
