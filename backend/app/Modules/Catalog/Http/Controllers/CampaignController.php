<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\ChangeCampaignStatus;
use App\Modules\Catalog\Actions\EditCampaign;
use App\Modules\Catalog\Actions\SaveCampaign;
use App\Modules\Catalog\Actions\SubmitCampaign;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Enums\Platform;
use App\Modules\Catalog\Http\Requests\CampaignRequest;
use App\Modules\Catalog\Http\Resources\CampaignResource;
use App\Modules\Catalog\Http\Resources\CampaignSummaryResource;
use App\Modules\Catalog\Models\Campaign;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CampaignController extends Controller
{
    public const PER_PAGE = 12;

    private const WITH = ['platforms', 'application.category', 'application.owner.profile'];

    /**
     * Catalogue public (§6) : pagination côté serveur, recherche et filtres.
     * Paramètres : q, platform, category, country, reward (with|without), open (1), sort (recent|oldest), page.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', Rule::in(Platform::values())],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'country' => ['nullable', Rule::in(config('countries.codes'))],
            'reward' => ['nullable', Rule::in(['with', 'without'])],
            'open' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['recent', 'oldest'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Campaign::query()->publiclyVisible()->with(self::WITH)
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn (Builder $w) => $w
                    ->where('campaigns.title', 'like', $like)
                    ->orWhere('campaigns.short_description', 'like', $like)
                    ->orWhereHas('application', fn (Builder $a) => $a->where('name', 'like', $like)));
            })
            ->when($filters['platform'] ?? null, fn (Builder $q, $p) => $q->whereHas('platforms', fn (Builder $w) => $w->where('platform', $p)))
            ->when($filters['category'] ?? null, fn (Builder $q, $slug) => $q->whereHas('application.category', fn (Builder $w) => $w->where('slug', $slug)))
            ->when($filters['country'] ?? null, fn (Builder $q, $code) => $q->where(fn (Builder $w) => $w
                ->whereNotExists(fn ($s) => $s->from('campaign_countries')->whereColumn('campaign_countries.campaign_id', 'campaigns.id'))
                ->orWhereExists(fn ($s) => $s->from('campaign_countries')->whereColumn('campaign_countries.campaign_id', 'campaigns.id')->where('country_code', $code))))
            ->when(($filters['reward'] ?? null) === 'with', fn (Builder $q) => $q->where('reward_enabled', true))
            ->when(($filters['reward'] ?? null) === 'without', fn (Builder $q) => $q->where('reward_enabled', false))
            ->when($request->boolean('open'), fn (Builder $q) => $q
                ->where(fn (Builder $w) => $w->where('campaigns.status', CampaignStatus::Published->value)
                    ->orWhere(fn (Builder $f) => $f->where('campaigns.status', CampaignStatus::RecruitmentFull->value)->where('waitlist_enabled', true)))
                ->where(fn (Builder $w) => $w->whereNull('apply_deadline')->orWhereDate('apply_deadline', '>=', today())))
            ->orderBy('published_at', ($filters['sort'] ?? 'recent') === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', ($filters['sort'] ?? 'recent') === 'oldest' ? 'asc' : 'desc');

        $page = $query->paginate(self::PER_PAGE)->withQueryString();
        Campaign::preloadCountries($page->items());

        return CampaignSummaryResource::collection($page);
    }

    public function show(Campaign $campaign): CampaignResource
    {
        Gate::authorize('view', $campaign);
        Campaign::preloadCountries([$campaign->load(self::WITH)]);

        return (new CampaignResource($campaign))->withDetails();
    }

    /** Mes campagnes, tous statuts (espace développeur). */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $campaigns = Campaign::query()->with(self::WITH)
            ->whereHas('application', fn (Builder $q) => $q->where('owner_id', $request->user()->id))
            ->latest()->get();
        Campaign::preloadCountries($campaigns);

        return CampaignResource::collection($campaigns);
    }

    public function store(CampaignRequest $request, SaveCampaign $save): JsonResponse
    {
        $application = $request->application() ?? abort(404);

        $campaign = $save($application, null, $request->campaignData(), $request->validated('platforms'), $request->validated('target_countries'));

        return (new CampaignResource($campaign))->response()->setStatusCode(201);
    }

    /** Brouillon : reste un brouillon. Campagne publiée ou complète : repasse en modération. */
    public function update(CampaignRequest $request, Campaign $campaign, EditCampaign $edit): CampaignResource
    {
        Gate::authorize('manage', $campaign);
        if (! $campaign->statusEnum()->isEditable()) {
            throw ValidationException::withMessages(['campaign' => __('validation.campaign_not_editable')]);
        }

        $edit($campaign, $request->user(), $request->campaignData(), $request->validated('platforms'), $request->validated('target_countries'));

        return $this->fresh($campaign);
    }

    /** « Publier » : envoie la campagne en modération (décision Q7). */
    public function publish(Request $request, Campaign $campaign, SubmitCampaign $submit): CampaignResource
    {
        Gate::authorize('manage', $campaign);
        $request->validate(['compliance_accepted' => ['accepted']]);

        $this->guardTransition($campaign, CampaignStatus::PendingModeration);
        $submit($campaign, $request->user(), true);

        return $this->fresh($campaign);
    }

    /** Ferme le recrutement : la campagne passe « en cours ». */
    public function close(Request $request, Campaign $campaign, ChangeCampaignStatus $change): CampaignResource
    {
        return $this->ownerTransition($request, $campaign, CampaignStatus::InProgress, $change);
    }

    public function complete(Request $request, Campaign $campaign, ChangeCampaignStatus $change): CampaignResource
    {
        return $this->ownerTransition($request, $campaign, CampaignStatus::Completed, $change);
    }

    public function archive(Request $request, Campaign $campaign, ChangeCampaignStatus $change): CampaignResource
    {
        return $this->ownerTransition($request, $campaign, CampaignStatus::Archived, $change);
    }

    /** Retire une campagne de la modération pour la modifier. */
    public function withdraw(Request $request, Campaign $campaign, ChangeCampaignStatus $change): CampaignResource
    {
        Gate::authorize('manage', $campaign);
        if ($campaign->status !== CampaignStatus::PendingModeration->value) {
            throw ValidationException::withMessages(['campaign' => __('validation.campaign_not_editable')]);
        }

        return $this->ownerTransition($request, $campaign, CampaignStatus::Draft, $change);
    }

    private function ownerTransition(Request $request, Campaign $campaign, CampaignStatus $to, ChangeCampaignStatus $change): CampaignResource
    {
        Gate::authorize('manage', $campaign);
        $this->guardTransition($campaign, $to);
        // Un propriétaire ne peut pas lever lui-même une suspension.
        if ($campaign->status === CampaignStatus::Suspended->value && $to !== CampaignStatus::Archived) {
            abort(403);
        }
        $change($campaign, $to, $request->user());

        return $this->fresh($campaign);
    }

    private function guardTransition(Campaign $campaign, CampaignStatus $to): void
    {
        if (! in_array($to->value, CampaignStatus::transitions()[$campaign->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => __('validation.invalid_transition')]);
        }
    }

    private function fresh(Campaign $campaign): CampaignResource
    {
        $campaign = $campaign->fresh(self::WITH);
        Campaign::preloadCountries([$campaign]);

        return new CampaignResource($campaign);
    }
}
