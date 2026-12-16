<?php

namespace App\Support\StatusHistory;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Point de passage unique pour changer un statut.
 * Vérifie que la transition est autorisée, l'applique et l'historise (auteur, date, motif).
 *
 * @see docs/01-conception.md §3.3
 */
class StatusTransitioner
{
    /**
     * @param  array<string, list<string>>  $allowed  transitions autorisées : statut d'origine => statuts cibles
     */
    public function transition(
        Model $entity,
        string $to,
        array $allowed,
        ?User $actor,
        ?string $reason = null,
        string $attribute = 'status',
    ): Model {
        $from = $entity->getAttribute($attribute);

        if (! in_array($to, $allowed[$from] ?? [], true)) {
            throw InvalidTransition::between($entity->getMorphClass(), $from, $to);
        }

        return DB::transaction(function () use ($entity, $attribute, $from, $to, $actor, $reason) {
            $entity->setAttribute($attribute, $to);
            $entity->save();

            StatusHistory::create([
                'entity_type' => $entity->getMorphClass(),
                'entity_id' => $entity->getKey(),
                'from_status' => $from,
                'to_status' => $to,
                'actor_id' => $actor?->getKey(),
                'reason' => $reason,
            ]);

            return $entity;
        });
    }
}
