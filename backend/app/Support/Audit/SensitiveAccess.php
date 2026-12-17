<?php

namespace App\Support\Audit;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Journal des consultations de données sensibles (e-mail de test d'un candidat…), §6.4 et §17.3.
 * Lignes immuables : elles servent de preuve en cas de litige.
 */
class SensitiveAccess extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['actor_id', 'action', 'subject_type', 'subject_id', 'ip'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Sensitive access rows are immutable.'));
        static::deleting(fn () => throw new LogicException('Sensitive access rows are immutable.'));
    }

    public static function record(?User $actor, string $action, Model $subject, ?string $ip): self
    {
        return self::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'ip' => $ip,
        ]);
    }
}
