<?php

namespace App\Support\StatusHistory;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/** Ligne d'historique immuable. */
class StatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['entity_type', 'entity_id', 'from_status', 'to_status', 'actor_id', 'reason'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Status history rows are immutable.'));
        static::deleting(fn () => throw new LogicException('Status history rows are immutable.'));
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
