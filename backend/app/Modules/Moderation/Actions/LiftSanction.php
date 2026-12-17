<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Moderation\Models\AdminLog;
use App\Modules\Moderation\Models\Sanction;
use App\Modules\Moderation\Notifications\AccountStatusChanged;
use App\Modules\Moderation\Support\AccountStatus;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rétablir un membre : par un administrateur (avec un motif), ou automatiquement à la fin d'une suspension datée ($actor = null).
 * Les campagnes suspendues lors d'un bannissement ne sont pas rétablies automatiquement : un modérateur les revoit une à une.
 */
class LiftSanction
{
    public function __construct(private readonly StatusTransitioner $transitioner) {}

    public function __invoke(?User $actor, User $member, ?string $reason = null): void
    {
        $lifted = DB::transaction(function () use ($actor, $member, $reason) {
            $member = User::query()->lockForUpdate()->findOrFail($member->id);
            if ($member->status === User::STATUS_ACTIVE) {
                if ($actor === null) {
                    return false;
                }
                throw ValidationException::withMessages(['user' => __('validation.not_sanctioned')]);
            }

            Sanction::query()->where('user_id', $member->id)->inForce()->update([
                'lifted_at' => now(), 'lifted_by' => $actor?->id, 'lift_reason' => $reason ?? 'expired',
            ]);
            $this->transitioner->transition($member, User::STATUS_ACTIVE, AccountStatus::transitions(), $actor, $reason ?? 'expired');

            AdminLog::record($actor, $actor ? 'user.reinstated' : 'user.suspension_expired', $member, array_filter(['reason' => $reason]));

            return true;
        });

        if ($lifted) {
            $member->notify(new AccountStatusChanged('reinstated', $reason));
        }
    }
}
