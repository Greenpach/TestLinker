<?php

namespace App\Support\Attachments;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Pièce jointe privée : jamais d'adresse publique, téléchargement après contrôle d'accès. */
class Attachment extends Model
{
    public const UPDATED_AT = null;

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }
}
