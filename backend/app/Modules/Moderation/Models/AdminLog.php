<?php

namespace App\Modules\Moderation\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Journal d'audit de l'administration (§4.4) : chaque décision d'un modérateur ou d'un administrateur.
 * Lignes immuables. Le contenu de payload ne contient jamais d'e-mail de test, de lien de test ni de mot de passe.
 */
class AdminLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['actor_id', 'action', 'target_type', 'target_id', 'payload', 'ip'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Admin log rows are immutable.'));
        static::deleting(fn () => throw new LogicException('Admin log rows are immutable.'));
    }

    /** @param  array<string, mixed>  $payload */
    public static function record(?User $actor, string $action, ?Model $target = null, array $payload = []): self
    {
        return self::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
            'payload' => $payload ?: null,
            'ip' => request()?->ip(),
        ]);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }
}
