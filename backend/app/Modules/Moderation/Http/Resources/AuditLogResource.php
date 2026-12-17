<?php

namespace App\Modules\Moderation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Une ligne du journal d'audit. */
class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'actor' => $this->actor?->profile?->username,
            'target' => $this->target_type ? ['type' => $this->target_type, 'id' => $this->target_id] : null,
            'payload' => $this->payload,
            'ip' => $this->ip,
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
