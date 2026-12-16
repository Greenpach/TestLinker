<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'icon_url' => ImageStore::url($this->icon_path),
            'public_url' => $this->public_url,
            'platforms' => $this->platforms(),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'developer' => $this->whenLoaded('owner', fn () => ['username' => $this->owner->profile->username]),
            'is_mine' => $request->user()?->id === $this->owner_id,
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
