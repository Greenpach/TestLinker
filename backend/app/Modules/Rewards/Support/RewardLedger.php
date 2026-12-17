<?php

namespace App\Modules\Rewards\Support;

use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Rewards\Enums\RewardStatus;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Testing\Models\TestParticipation;
use App\Support\StatusHistory\StatusTransitioner;

/**
 * Cycle de vie automatique d'une récompense, piloté par la participation. À appeler dans la transaction
 * qui verrouille la campagne. Rien ici ne marque une récompense comme payée : c'est toujours une déclaration.
 */
class RewardLedger
{
    public function __construct(private readonly StatusTransitioner $transitioner) {}

    /** Lien envoyé : la récompense de la campagne est annoncée au testeur (si la campagne en propose une). */
    public function announce(TestParticipation $participation, Campaign $campaign, ?User $actor): void
    {
        $record = $this->record($participation);
        if ($record === null) {
            if (! $campaign->reward_enabled) {
                return;
            }
            $record = new RewardRecord;
            $record->forceFill([
                'participation_id' => $participation->id,
                'status' => RewardStatus::Announced->value,
                'amount' => $campaign->reward_amount,
                'currency' => $campaign->reward_currency,
            ])->save();

            return;
        }

        if ($record->status === RewardStatus::Cancelled->value) {
            $record->forceFill(['cancelled_at' => null, 'status_reason' => null]);
            $this->move($record, RewardStatus::Announced, $actor, 'new_link');
        }
    }

    /** Participation validée : la récompense devient due. Le montant suit la campagne si elle propose encore une récompense. */
    public function makeDue(TestParticipation $participation, Campaign $campaign, ?User $actor): void
    {
        $record = $this->record($participation);
        if ($record === null && ! $campaign->reward_enabled) {
            return;
        }
        if ($record === null) {
            // Récompense ajoutée à la campagne après l'envoi du lien.
            $this->announce($participation, $campaign, $actor);
            $record = $this->record($participation);
        }
        if ($record->status !== RewardStatus::Announced->value) {
            return;
        }
        if ($campaign->reward_enabled) {
            $record->forceFill(['amount' => $campaign->reward_amount, 'currency' => $campaign->reward_currency]);
        }
        $record->forceFill(['due_at' => now()]);
        $this->move($record, RewardStatus::Due, $actor);
    }

    /** Participation abandonnée ou non validée : la récompense annoncée est annulée. */
    public function cancel(TestParticipation $participation, ?User $actor, ?string $reason): void
    {
        $record = $this->record($participation);
        if ($record === null || $record->status !== RewardStatus::Announced->value) {
            return;
        }
        $record->forceFill(['cancelled_at' => now(), 'status_reason' => $reason]);
        $this->move($record, RewardStatus::Cancelled, $actor, $reason);
    }

    public function move(RewardRecord $record, RewardStatus $to, ?User $actor, ?string $reason = null): RewardRecord
    {
        /** @var RewardRecord */
        return $this->transitioner->transition($record, $to->value, RewardStatus::transitions(), $actor, $reason);
    }

    private function record(TestParticipation $participation): ?RewardRecord
    {
        return RewardRecord::query()->where('participation_id', $participation->id)->lockForUpdate()->first();
    }
}
