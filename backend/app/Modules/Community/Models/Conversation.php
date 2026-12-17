<?php

namespace App\Modules\Community\Models;

use App\Models\User;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Conversation entre le développeur d'une campagne et l'un de ses candidats (Q9). Une par candidature. */
class Conversation extends Model
{
    protected $fillable = ['campaign_candidate_id'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CampaignCandidate::class, 'campaign_candidate_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('last_read_message_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function hasParticipant(User $user): bool
    {
        return $this->participants()->whereKey($user->id)->exists();
    }
}
