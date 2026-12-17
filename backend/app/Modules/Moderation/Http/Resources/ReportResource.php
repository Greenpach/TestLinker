<?php

namespace App\Modules\Moderation\Http\Resources;

use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un signalement vu par un modérateur. Le texte d'un message signalé n'apparaît que dans le détail,
 * et son affichage est journalisé.
 */
class ReportResource extends JsonResource
{
    public bool $withContent = false;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reason' => $this->reason,
            'details' => $this->details,
            'status' => $this->status,
            'resolution' => $this->resolution,
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'handled_at' => $this->handled_at?->toIso8601ZuluString(),
            'reporter' => $this->reporter?->profile?->username,
            'handled_by' => $this->handler?->profile?->username,
            'open_reports_on_target' => $this->when(isset($this->open_on_target), fn () => (int) $this->open_on_target),
            'target' => $this->target(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function target(): ?array
    {
        $target = $this->reportable;

        return match (true) {
            $target instanceof User => [
                'type' => 'user',
                'id' => $target->id,
                'username' => $target->profile?->username,
                'status' => $target->status,
            ],
            $target instanceof Campaign => [
                'type' => 'campaign',
                'id' => $target->id,
                'title' => $target->title,
                'status' => $target->status,
                'owner' => ['id' => $target->application?->owner?->id, 'username' => $target->application?->owner?->profile?->username],
            ],
            $target instanceof Message => [
                'type' => 'message',
                'id' => $target->id,
                'sender' => ['id' => $target->sender?->id, 'username' => $target->sender?->profile?->username, 'status' => $target->sender?->status],
                'sent_at' => $target->created_at->toIso8601ZuluString(),
                'body' => $this->when($this->withContent, $target->body),
            ],
            // Le contenu signalé a été supprimé (compte supprimé, par exemple).
            default => null,
        };
    }
}
