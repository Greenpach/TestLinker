<?php

namespace App\Modules\Community\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Signalement d'un membre, d'une campagne ou d'un message (§4.4). Traité par les modérateurs (lot 7). */
class Report extends Model
{
    public const REASONS = ['spam', 'scam', 'abuse', 'inappropriate', 'other'];

    public const OPEN = 'open';

    /** Signalement fondé : une mesure a été prise (ou le contenu a été corrigé). */
    public const RESOLVED = 'resolved';

    /** Signalement classé sans suite. */
    public const DISMISSED = 'dismissed';

    public const STATUSES = [self::OPEN, self::RESOLVED, self::DISMISSED];

    protected $attributes = ['status' => self::OPEN];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
