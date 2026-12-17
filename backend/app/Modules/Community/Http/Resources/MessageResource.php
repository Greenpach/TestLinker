<?php

namespace App\Modules\Community\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'mine' => $this->sender_id === $request->user()->id,
            'sent_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
