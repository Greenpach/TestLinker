<?php

namespace App\Modules\Moderation\Http\Resources;

use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un membre vu depuis l'administration. L'adresse e-mail n'est montrée qu'à qui peut sanctionner (users.suspend) :
 * un modérateur voit le pseudonyme, le statut et l'activité, pas les coordonnées.
 */
class MemberResource extends JsonResource
{
    /** @var array<string, mixed>|null */
    public ?array $details = null;

    public function toArray(Request $request): array
    {
        $profile = $this->profile;

        return [
            'id' => $this->id,
            'username' => $profile?->username,
            'avatar_url' => ImageStore::url($profile?->avatar_path),
            'email' => $this->when($request->user()->hasPermission('users.suspend'), $this->email),
            'email_verified' => $this->email_verified_at !== null,
            'country_code' => $this->country_code,
            'status' => $this->status,
            'roles' => $this->roles->pluck('name')->values(),
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'details' => $this->when($this->details !== null, fn () => $this->details),
        ];
    }
}
