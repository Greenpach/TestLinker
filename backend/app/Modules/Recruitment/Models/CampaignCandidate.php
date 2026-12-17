<?php

namespace App\Modules\Recruitment\Models;

use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Identity\Models\Device;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Testing\Models\TestInvitation;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Models\TestReport;
use Database\Factories\CampaignCandidateFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    /** Tous les liens envoyés, y compris ceux remplacés (historique, §6.4). */
    public function invitations(): HasMany
    {
        return $this->hasMany(TestInvitation::class)->orderByDesc('sent_at')->orderByDesc('id');
    }

    /** Lien en vigueur : le dernier envoyé, non remplacé. */
    public function currentInvitation(): HasOne
    {
        return $this->hasOne(TestInvitation::class)->whereNull('superseded_at')->latestOfMany();
    }

    public function participation(): HasOne
    {
        return $this->hasOne(TestParticipation::class)->withCount('reports');
    }

    public function reports(): HasManyThrough
    {
        return $this->hasManyThrough(TestReport::class, TestParticipation::class, 'campaign_candidate_id', 'participation_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('campaign_candidates.status', CandidateStatus::activeValues());
    }
}
