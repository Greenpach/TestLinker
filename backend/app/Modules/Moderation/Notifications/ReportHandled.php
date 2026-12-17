<?php

namespace App\Modules\Moderation\Notifications;

use App\Modules\Community\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Prévient l'auteur d'un signalement qu'il a été examiné. La mesure prise envers l'autre membre n'est pas détaillée. */
class ReportHandled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Report $report) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'report.'.$this->report->status,
            'report_id' => $this->report->id,
        ];
    }
}
