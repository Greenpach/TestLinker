<?php

namespace App\Support\Attachments;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Enums\RewardStatus;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Models\TestReport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pièces jointes (lot 9) : rapports de test (§10.3), preuves de paiement (§7.4), justificatifs de litige (§12.3).
 * Visibles uniquement des deux parties concernées et des modérateurs chargés des litiges ; sinon 404.
 */
class AttachmentController extends Controller
{
    public function __construct(private readonly AttachmentStore $store) {}

    /** Le testeur joint un fichier à l'un de ses rapports. */
    public function forReport(Request $request, CampaignCandidate $candidacy, TestReport $report): JsonResponse
    {
        Gate::authorize('own', $candidacy);
        abort_unless($report->participation?->campaign_candidate_id === $candidacy->id, 404);

        return $this->attach($request, $report);
    }

    /** Le développeur joint une preuve de paiement, expurgée de toute information inutile. */
    public function forReward(Request $request, Campaign $campaign, CampaignCandidate $candidate): JsonResponse
    {
        Gate::authorize('decide', $candidate);
        $reward = $candidate->participation?->reward;
        abort_if($reward === null, 404);
        if (! in_array($reward->status, [RewardStatus::PaidDeclared->value, RewardStatus::Received->value, RewardStatus::Contested->value], true)) {
            throw ValidationException::withMessages(['file' => __('validation.proof_after_payment')]);
        }

        return $this->attach($request, $reward);
    }

    /** L'une des deux parties joint un justificatif à un litige ouvert. */
    public function forDispute(Request $request, Dispute $dispute): JsonResponse
    {
        Gate::authorize('participate', $dispute);
        if (! $dispute->isOpen()) {
            throw ValidationException::withMessages(['file' => __('validation.dispute_closed')]);
        }

        return $this->attach($request, $dispute);
    }

    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_unless(self::canView($request->user(), $attachment), 404);

        // Toujours en téléchargement, jamais affiché dans la page : aucun contenu actif ne s'exécute.
        return Storage::disk(AttachmentStore::disk())->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public static function canView(User $user, Attachment $attachment): bool
    {
        if ($user->hasPermission('disputes.handle')) {
            return true;
        }
        $subject = $attachment->attachable;

        return match (true) {
            $subject instanceof Dispute => $subject->involves($user),
            $subject instanceof TestReport => self::isParty($user, $subject->participation),
            $subject instanceof RewardRecord => self::isParty($user, $subject->participation),
            default => false,
        };
    }

    /** Le testeur concerné ou le propriétaire de la campagne. */
    private static function isParty(User $user, ?TestParticipation $participation): bool
    {
        $candidate = $participation?->candidate;
        if ($candidate === null) {
            return false;
        }

        return $candidate->user_id === $user->id || $candidate->campaign->isOwnedBy($user);
    }

    private function attach(Request $request, Model $attachable): JsonResponse
    {
        $request->validate(['file' => AttachmentStore::rules()]);
        $attachment = $this->store->attach($attachable, $request->user(), $request->file('file'));

        return (new AttachmentResource($attachment))->response()->setStatusCode(201);
    }
}
