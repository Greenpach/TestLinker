<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use App\Modules\Billing\Enums\BillingPeriod;
use App\Modules\Billing\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Paiement d'une période d'abonnement auprès du prestataire. */
class Payment extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['raw_event'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'raw_event' => 'array',
            'confirmed_at' => 'datetime',
            'failed_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    public function statusEnum(): PaymentStatus
    {
        return PaymentStatus::from($this->status);
    }

    public function periodEnum(): BillingPeriod
    {
        return BillingPeriod::from($this->period);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
