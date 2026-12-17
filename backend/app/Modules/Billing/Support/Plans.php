<?php

namespace App\Modules\Billing\Support;

use App\Models\User;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Catalog\Models\Campaign;

/** Offre en vigueur d'un membre et quota de campagnes actives qui en découle (§15, Q8). */
class Plans
{
    public function currentSubscription(User $user): ?Subscription
    {
        return Subscription::query()->current()->where('user_id', $user->id)
            ->with('plan')->orderByDesc('ends_at')->first();
    }

    public function free(): ?Plan
    {
        return Plan::query()->where('code', Plan::FREE)->first();
    }

    /** L'offre payante en cours, sinon l'offre gratuite. */
    public function effectivePlan(User $user): ?Plan
    {
        return $this->currentSubscription($user)?->plan ?? $this->free();
    }

    public function maxActiveCampaigns(User $user): int
    {
        return (int) ($this->effectivePlan($user)?->max_active_campaigns ?? config('plans.free.max_active_campaigns'));
    }

    /** Campagnes qui comptent dans le quota : pending_moderation, published, recruitment_full, in_progress (Q8). */
    public function activeCampaigns(User $user): int
    {
        return Campaign::query()->active()
            ->whereHas('application', fn ($q) => $q->where('owner_id', $user->id))
            ->count();
    }
}
