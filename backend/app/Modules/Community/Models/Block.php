<?php

namespace App\Modules\Community\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un membre en bloque un autre : plus aucun message ne passe entre eux, dans un sens comme dans l'autre. */
class Block extends Model
{
    protected $fillable = ['blocker_id', 'blocked_id'];

    public const UPDATED_AT = null;

    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }

    public static function between(int $a, int $b): bool
    {
        return self::query()
            ->where(fn ($q) => $q->where('blocker_id', $a)->where('blocked_id', $b))
            ->orWhere(fn ($q) => $q->where('blocker_id', $b)->where('blocked_id', $a))
            ->exists();
    }
}
