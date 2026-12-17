<?php

namespace App\Modules\Rewards\Support;

use App\Models\User;
use App\Modules\Rewards\Enums\DisputeStatus;
use App\Modules\Rewards\Models\Dispute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** Ouverture d'un litige, dans la transaction qui verrouille la campagne. Un seul litige ouvert à la fois par sujet. */
class Disputes
{
    public function open(Model $subject, User $opener, User $respondent, string $reason): Dispute
    {
        $exists = Dispute::query()
            ->where('disputable_type', $subject->getMorphClass())
            ->where('disputable_id', $subject->getKey())
            ->where('status', DisputeStatus::Open->value)
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages(['dispute' => __('validation.dispute_already_open')]);
        }

        $dispute = new Dispute;
        $dispute->forceFill([
            'disputable_type' => $subject->getMorphClass(),
            'disputable_id' => $subject->getKey(),
            'opened_by' => $opener->id,
            'respondent_id' => $respondent->id,
            'reason' => $reason,
            'status' => DisputeStatus::Open->value,
        ])->save();

        return $dispute;
    }
}
