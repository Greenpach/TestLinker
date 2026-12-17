<?php

namespace App\Modules\Testing\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Un lien de test avec ses instructions : réservé au testeur concerné et au propriétaire (§5). */
class InvitationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'test_url' => $this->test_url,
            'instructions' => $this->instructions,
            'sent_at' => $this->sent_at->toIso8601ZuluString(),
            'viewed_at' => $this->viewed_at?->toIso8601ZuluString(),
            'superseded_at' => $this->superseded_at?->toIso8601ZuluString(),
        ];
    }
}
