<?php

namespace App\Modules\Testing\Models;

use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Testing\Enums\ParticipationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Participation d'un testeur à qui un lien a été envoyé (§6.5). */
class TestParticipation extends Model
{
    protected $attributes = ['status' => 'not_started'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'validated_at' => 'datetime',
            'disputed_at' => 'datetime',
            'abandoned_at' => 'datetime',
            'clarification_requested_at' => 'datetime',
            'abandoned_by_tester' => 'boolean',
        ];
    }

    public function statusEnum(): ParticipationStatus
    {
        return ParticipationStatus::from($this->status);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CampaignCandidate::class, 'campaign_candidate_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(TestReport::class, 'participation_id');
    }

    public function reward(): HasOne
    {
        return $this->hasOne(RewardRecord::class, 'participation_id');
    }

    /** Dernier litige sur la participation elle-même (contestation du développeur). */
    public function latestDispute(): MorphOne
    {
        return $this->morphOne(Dispute::class, 'disputable')->latestOfMany();
    }
}
