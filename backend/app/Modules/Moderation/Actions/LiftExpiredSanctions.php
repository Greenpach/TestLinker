<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Moderation\Models\Sanction;

/** Lève les suspensions arrivées à leur date de fin (tâche planifiée, et à la connexion du membre concerné). */
class LiftExpiredSanctions
{
    public function __construct(private readonly LiftSanction $lift) {}

    public function __invoke(?User $only = null): int
    {
        $expired = Sanction::query()->inForce()
            ->where('type', Sanction::SUSPENSION)
            ->whereNotNull('ends_at')->where('ends_at', '<=', now())
            ->when($only, fn ($q) => $q->where('user_id', $only->id))
            ->with('user')
            ->get();

        $count = 0;
        foreach ($expired as $sanction) {
            // Le membre a pu être banni entre-temps : on ne lève que s'il est encore simplement suspendu.
            if ($sanction->user?->status === User::STATUS_SUSPENDED) {
                ($this->lift)(null, $sanction->user);
                $count++;
            }
        }

        return $count;
    }
}
