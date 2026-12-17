<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Models\Message;
use App\Modules\Community\Models\Report;
use App\Modules\Moderation\Actions\HandleReport;
use App\Modules\Moderation\Http\Resources\ReportResource;
use App\Support\Audit\SensitiveAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * File des signalements (permission reports.handle). Le modérateur clôt un signalement (fondé ou sans suite)
 * avec une décision écrite ; s'il faut agir, il suspend la campagne (file de modération) ou fait sanctionner le membre.
 */
class ReportModerationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Report::STATUSES)],
            'type' => ['nullable', Rule::in(['user', 'campaign', 'message'])],
        ]);
        $status = $filters['status'] ?? Report::OPEN;

        $reports = $this->query()
            ->where('status', $status)
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('reportable_type', $type))
            // Nombre de signalements ouverts sur le même contenu : aide à prioriser.
            ->addSelect(['open_on_target' => Report::query()->from('reports as same')
                ->selectRaw('COUNT(*)')
                ->whereColumn('same.reportable_type', 'reports.reportable_type')
                ->whereColumn('same.reportable_id', 'reports.reportable_id')
                ->where('same.status', Report::OPEN)])
            ->when($status === Report::OPEN, fn ($q) => $q->orderBy('created_at')->orderBy('id'), fn ($q) => $q->latest('handled_at')->latest('id'))
            ->paginate(20)->withQueryString();

        return ReportResource::collection($reports);
    }

    public function show(Request $request, Report $report): ReportResource
    {
        $report = $this->query()->findOrFail($report->id);
        // Le texte d'un message privé n'est montré qu'ici, et chaque affichage est journalisé.
        if ($report->reportable instanceof Message) {
            SensitiveAccess::record($request->user(), 'message.view_report', $report->reportable, $request->ip());
        }

        $resource = new ReportResource($report);
        $resource->withContent = true;

        return $resource;
    }

    public function resolve(Request $request, Report $report, HandleReport $handle): JsonResponse
    {
        return $this->close($request, $report, Report::RESOLVED, $handle);
    }

    public function dismiss(Request $request, Report $report, HandleReport $handle): JsonResponse
    {
        return $this->close($request, $report, Report::DISMISSED, $handle);
    }

    private function close(Request $request, Report $report, string $outcome, HandleReport $handle): JsonResponse
    {
        $data = $request->validate(['resolution' => ['required', 'string', 'max:2000']]);
        $closed = $handle($request->user(), $report, $outcome, $data['resolution']);

        $resource = new ReportResource($this->query()->findOrFail($report->id));

        return $resource->additional(['meta' => ['reports_closed' => $closed]])->response();
    }

    /** @return Builder<Report> */
    private function query(): Builder
    {
        return Report::query()->select('reports.*')->with([
            'reporter.profile',
            'handler.profile',
            'reportable' => fn (MorphTo $morph) => $morph->morphWith([
                User::class => ['profile'],
                Campaign::class => ['application.owner.profile'],
                Message::class => ['sender.profile'],
            ]),
        ]);
    }
}
