<?php

namespace App\Modules\Rewards\Models;

use App\Modules\Rewards\Enums\RewardStatus;
use App\Modules\Testing\Models\TestParticipation;
use App\Support\Attachments\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Récompense d'un testeur pour une participation. Montant et devise copiés depuis la campagne. */
class RewardRecord extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_at' => 'datetime',
            'paid_declared_at' => 'datetime',
            'received_at' => 'datetime',
            'contested_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function statusEnum(): RewardStatus
    {
        return RewardStatus::from($this->status);
    }

    public function participation(): BelongsTo
    {
        return $this->belongsTo(TestParticipation::class, 'participation_id');
    }

    public function openDispute(): MorphOne
    {
        return $this->morphOne(Dispute::class, 'disputable')->where('status', 'open')->latestOfMany();
    }

    public function latestDispute(): MorphOne
    {
        return $this->morphOne(Dispute::class, 'disputable')->latestOfMany();
    }

    /** Pièces jointes facultatives (lot 9). */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('id');
    }
}
