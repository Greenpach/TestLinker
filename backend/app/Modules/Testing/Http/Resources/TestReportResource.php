<?php

namespace App\Modules\Testing\Http\Resources;

use App\Support\Attachments\AttachmentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'features_tested' => $this->features_tested,
            'description' => $this->description,
            'steps' => $this->steps,
            'expected' => $this->expected,
            'actual' => $this->actual,
            'suggestions' => $this->suggestions,
            'handled_at' => $this->handled_at?->toIso8601ZuluString(),
            'developer_reply' => $this->developer_reply,
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'attachments' => AttachmentResource::collection($this->attachments),
        ];
    }
}
