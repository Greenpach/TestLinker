<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\ApplicationRequest;
use App\Modules\Catalog\Http\Resources\ApplicationResource;
use App\Modules\Catalog\Http\Resources\CampaignSummaryResource;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Support\Media\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApplicationController extends Controller
{
    public function __construct(private readonly ImageStore $images) {}

    /** Mes applications (espace développeur). */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $apps = Application::query()->with('category')
            ->where('owner_id', $request->user()->id)
            ->latest()->get();

        return ApplicationResource::collection($apps);
    }

    /** Fiche publique d'une application et ses campagnes publiques. */
    public function show(Application $application): JsonResponse
    {
        $application->load('category', 'owner.profile');
        $campaigns = $application->campaigns()->publiclyVisible()
            ->with('platforms', 'application.category', 'application.owner.profile')
            ->latest('published_at')->get();
        Campaign::preloadCountries($campaigns);

        return response()->json([
            'data' => (new ApplicationResource($application))->resolve(request()),
            'campaigns' => CampaignSummaryResource::collection($campaigns)->resolve(request()),
        ]);
    }

    public function store(ApplicationRequest $request): JsonResponse
    {
        $app = DB::transaction(function () use ($request) {
            $app = new Application($request->safe()->except('platforms'));
            $app->owner()->associate($request->user());
            $app->save();
            $app->syncPlatforms($request->validated('platforms'));

            return $app;
        });

        return (new ApplicationResource($app->load('category')))->response()->setStatusCode(201);
    }

    public function update(ApplicationRequest $request, Application $application): ApplicationResource
    {
        Gate::authorize('update', $application);

        DB::transaction(function () use ($request, $application) {
            $application->update($request->safe()->except('platforms'));
            $application->syncPlatforms($request->validated('platforms'));
        });

        return new ApplicationResource($application->load('category'));
    }

    public function uploadIcon(Request $request, Application $application): ApplicationResource
    {
        Gate::authorize('update', $application);
        $request->validate(['icon' => ['required', ...ImageStore::rules()]]);

        $old = $application->icon_path;
        $application->update(['icon_path' => $this->images->store($request->file('icon'), 'icons')]);
        $this->images->delete($old);

        return new ApplicationResource($application->load('category'));
    }

    /** Suppression possible seulement si aucune campagne n'a dépassé le stade de brouillon. */
    public function destroy(Application $application): Response
    {
        Gate::authorize('delete', $application);

        if ($application->campaigns()->where('status', '!=', 'draft')->exists()) {
            throw ValidationException::withMessages(['application' => __('validation.application_has_campaigns')]);
        }

        $icon = $application->icon_path;
        $application->delete();
        $this->images->delete($icon);

        return response()->noContent();
    }
}
