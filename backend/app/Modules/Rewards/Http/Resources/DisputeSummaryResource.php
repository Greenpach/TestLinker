<?php

namespace App\Modules\Rewards\Http\Resources;

use App\Support\Attachments\AttachmentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Un litige vu par l'une des deux parties : ce que chacun a dit, la décision, et ce que l'utilisateur peut faire. */
class DisputeSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $userId = $request->user()?->id;
        $open = $this->isOpen();

        return [
            'id' => $this->id,
            'kind' => $this->kind(),
            'status' => $this->status,
            'outcome' => $this->outcome,
            'reason' => $this->reason,
            'response' => $this->response,
            'resolution' => $this->resolution,
            'opened_at' => $this->created_at->toIso8601ZuluString(),
            'responded_at' => $this->responded_at?->toIso8601ZuluString(),
            'resolved_at' => $this->resolved_at?->toIso8601ZuluString(),
            'opened_by_me' => $userId !== null && $this->opened_by === $userId,
            'can_respond' => $open && $userId !== null && $this->respondent_id === $userId,
            'attachments' => AttachmentResource::collection($this->attachments),
            'can_attach' => $open,
            'can_withdraw' => $open && $userId !== null && $this->opened_by === $userId,
        ];
    }
}
