<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use App\Modules\Billing\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Période d'abonnement prépayée. Elle est en cours tant que ends_at n'est pas dépassée. */
class Subscription extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'renews' => 'boolean',
            'cancelled_at' => 'datetime',
            'expiry_reminded_at' => 'datetime',
        ];
    }

    /** En cours : active et pas encore arrivée à échéance (même si la tâche planifiée n'est pas encore passée). */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active->value)->where('ends_at', '>', now());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
