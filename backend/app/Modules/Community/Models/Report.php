<?php

namespace App\Modules\Community\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Signalement d'un membre, d'une campagne ou d'un message (§4.4). Traité par les modérateurs au lot 7. */
class Report extends Model
{
    public const REASONS = ['spam', 'scam', 'abuse', 'inappropriate', 'other'];

    protected $attributes = ['status' => 'open'];

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }
}
