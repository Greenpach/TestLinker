<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\ChangeCampaignStatus;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Http\Resources\CampaignResource;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Moderation\Models\AdminLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** File de modération des campagnes (§16.3). Réservée à la permission campaigns.moderate. */
class ModerationController extends Controller
{
    private const WITH = ['platforms', 'application.category', 'application.owner.profile'];

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('moderate', Campaign::class);
        $status = $request->validate(['status' => ['nullable', Rule::in(['pending_moderation', 'suspended'])]])['status'] ?? 'pending_moderation';

        $campaigns = Campaign::query()->with(self::WITH)->where('status', $status)
            ->orderBy('submitted_at')->orderBy('id') // les plus anciennes d'abord
            ->paginate(20)->withQueryString();
        Campaign::preloadCountries($campaigns->items());

        return CampaignResource::collection($campaigns);
    }

    public function approve(Request $request, Campaign $campaign, ChangeCampaignStatus $change): CampaignResource
    {
        return $this->decide($request, $campaign, CampaignStatus::PendingModeration, CampaignStatus::Published, $change, reasonRequired: false);
    }

    public function requestChanges(Request $request, Campaign $campaign, ChangeCampaignStatus $change): CampaignResource
    {
        return $this->decide($request, $campaign, CampaignStatus::PendingModeration, CampaignStatus::Draft, $change);
    }

    public function suspend(Request $request, Campaign $campaign, ChangeCampaignStatus $change): CampaignResource
    {
        Gate::authorize('moderate', Campaign::class);
        if (! in_array($campaign->status, [CampaignStatus::Published->value, CampaignStatus::RecruitmentFull->value, CampaignStatus::InProgress->value], true)) {
            throw ValidationException::withMessages(['status' => __('validation.invalid_transition')]);
        }

        return $this->apply($request, $campaign, CampaignStatus::Suspended, $change, true);
    }

    public function reinstate(Request $request, Campaign $campaign, ChangeCampaignStatus $change): CampaignResource
    {
        return $this->decide($request, $campaign, CampaignStatus::Suspended, CampaignStatus::Published, $change, reasonRequired: false);
    }

    private function decide(Request $request, Campaign $campaign, CampaignStatus $from, CampaignStatus $to, ChangeCampaignStatus $change, bool $reasonRequired = true): CampaignResource
    {
        Gate::authorize('moderate', Campaign::class);
        if ($campaign->status !== $from->value) {
            throw ValidationException::withMessages(['status' => __('validation.invalid_transition')]);
        }

        return $this->apply($request, $campaign, $to, $change, $reasonRequired);
    }

    private function apply(Request $request, Campaign $campaign, CampaignStatus $to, ChangeCampaignStatus $change, bool $reasonRequired): CampaignResource
    {
        $reason = $request->validate(['reason' => [$reasonRequired ? 'required' : 'nullable', 'string', 'max:2000']])['reason'] ?? null;

        $from = $campaign->status;
        $change($campaign, $to, $request->user(), $reason, notifyOwner: true);
        AdminLog::record($request->user(), 'campaign.'.$to->value, $campaign, array_filter(['from' => $from, 'reason' => $reason]));

        $campaign = $campaign->fresh(self::WITH);
        Campaign::preloadCountries([$campaign]);

        return new CampaignResource($campaign);
    }
}
