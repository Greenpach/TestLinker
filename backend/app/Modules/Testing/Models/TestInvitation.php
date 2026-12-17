<?php

namespace App\Modules\Testing\Models;

use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lien de test envoyé à un testeur (§6.4). Le lien et les instructions sont chiffrés en base. */
class TestInvitation extends Model
{
    protected $fillable = ['test_url', 'instructions'];

    /** Le lien n'apparaît jamais dans une sérialisation par défaut. */
    protected $hidden = ['test_url', 'instructions'];

    protected function casts(): array
    {
        return [
            'test_url' => 'encrypted',
            'instructions' => 'encrypted',
            'sent_at' => 'datetime',
            'viewed_at' => 'datetime',
            'superseded_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CampaignCandidate::class, 'campaign_candidate_id');
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('superseded_at');
    }
}
