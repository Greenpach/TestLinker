<?php

namespace App\Modules\Testing\Models;

use App\Support\Attachments\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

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

    /** Pièces jointes facultatives (lot 9). */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('id');
    }
}
