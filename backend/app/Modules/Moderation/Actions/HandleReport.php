<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Community\Models\Report;
use App\Modules\Moderation\Models\AdminLog;
use App\Modules\Moderation\Notifications\ReportHandled;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Clore un signalement : fondé (resolved) ou sans suite (dismissed), avec une décision écrite.
 * Les autres signalements encore ouverts sur le même contenu sont clos avec la même décision,
 * et chaque auteur est prévenu (sans détail sur la mesure prise envers l'autre membre).
 */
class HandleReport
{
    public function __invoke(User $moderator, Report $report, string $outcome, string $resolution): int
    {
        $closed = DB::transaction(function () use ($moderator, $report, $outcome, $resolution) {
            $report = Report::query()->lockForUpdate()->findOrFail($report->id);
            if ($report->status !== Report::OPEN) {
                throw ValidationException::withMessages(['status' => __('validation.report_closed')]);
            }

            $reports = Report::query()->lockForUpdate()->where([
                'reportable_type' => $report->reportable_type,
                'reportable_id' => $report->reportable_id,
                'status' => Report::OPEN,
            ])->get();

            foreach ($reports as $each) {
                $each->forceFill([
                    'status' => $outcome,
                    'resolution' => $resolution,
                    'handled_by' => $moderator->id,
                    'handled_at' => now(),
                ])->save();
            }

            AdminLog::record($moderator, 'report.'.$outcome, $report, [
                'target' => $report->reportable_type.':'.$report->reportable_id,
                'reports_closed' => $reports->count(),
                'resolution' => $resolution,
            ]);

            return $reports;
        });

        $closed->load('reporter');
        foreach ($closed as $each) {
            $each->reporter?->notify(new ReportHandled($each));
        }

        return $closed->count();
    }
}
