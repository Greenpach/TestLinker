<?php

namespace App\Modules\Rewards\Models;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Enums\DisputeStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Support\Attachments\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Litige sur une participation (contestée par le développeur) ou sur une récompense (réception contestée par le testeur).
 * Les deux parties s'expriment ; un modérateur (permission disputes.handle) tranche.
 */
class Dispute extends Model
{
    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function statusEnum(): DisputeStatus
    {
        return DisputeStatus::from($this->status);
    }

    public function isOpen(): bool
    {
        return $this->status === DisputeStatus::Open->value;
    }

    public function disputable(): MorphTo
    {
        return $this->morphTo();
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondent_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** La participation concernée, directement ou via la récompense. */
    public function participation(): TestParticipation
    {
        $subject = $this->disputable;

        return $subject instanceof RewardRecord ? $subject->participation : $subject;
    }

    public function candidate(): CampaignCandidate
    {
        return $this->participation()->candidate;
    }

    public function involves(User $user): bool
    {
        return in_array($user->id, [$this->opened_by, $this->respondent_id], true);
    }

    public function kind(): string
    {
        return $this->disputable_type === 'reward_record' ? 'reward' : 'participation';
    }

    /** Pièces jointes facultatives (lot 9). */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('id');
    }
}
