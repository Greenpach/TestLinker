<?php

namespace App\Modules\Recruitment\Models;

use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Identity\Models\Device;
use App\Modules\Recruitment\Enums\CandidateStatus;
use Database\Factories\CampaignCandidateFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(CampaignCandidateFactory::class)]
class CampaignCandidate extends Model
{
    use HasFactory;

    protected $fillable = ['testing_email', 'device_id'];

    /** L'adresse de test n'apparaît jamais dans une sérialisation par défaut. */
    protected $hidden = ['testing_email'];

    protected function casts(): array
    {
        return [
            'testing_email' => 'encrypted',
            'consent_at' => 'datetime',
            'applied_at' => 'datetime',
            'selected_at' => 'datetime',
            'console_added_at' => 'datetime',
            'rejected_at' => 'datetime',
            'withdrawn_at' => 'datetime',
            'queue_position' => 'integer',
        ];
    }

    public function statusEnum(): CandidateStatus
    {
        return CandidateStatus::from($this->status);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('campaign_candidates.status', CandidateStatus::activeValues());
    }
}
