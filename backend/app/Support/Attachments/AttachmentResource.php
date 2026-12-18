<?php

namespace App\Support\Attachments;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Pièce jointe : nom, type et taille ; le fichier se télécharge par /attachments/{id}, après contrôle d'accès. */
class AttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name,
            'mime' => $this->mime,
            'size' => $this->size,
            'mine' => $request->user()?->id === $this->uploader_id,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
