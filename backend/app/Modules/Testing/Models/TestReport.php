<?php

namespace App\Modules\Testing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rapport envoyé par un testeur : bug, suggestion ou retour d'expérience (§6.5). */
class TestReport extends Model
{
    public const TYPES = ['bug', 'suggestion', 'experience'];

    protected $fillable = ['type', 'features_tested', 'description', 'steps', 'expected', 'actual', 'suggestions'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function participation(): BelongsTo
    {
        return $this->belongsTo(TestParticipation::class, 'participation_id');
    }
}
