<?php

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\BillingPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Offre (§15) : gratuite ou payante, avec son quota de campagnes actives. */
class Plan extends Model
{
    public const FREE = 'free';

    public const PREMIUM = 'premium';

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort');
    }

    public function isFree(): bool
    {
        return $this->code === self::FREE;
    }

    public function price(BillingPeriod $period): string
    {
        return $period === BillingPeriod::Monthly ? $this->price_monthly : $this->price_yearly;
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'en' ? $this->name_en : $this->name_fr;
    }
}
