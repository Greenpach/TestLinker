<?php

namespace App\Modules\Community\Support;

use App\Models\User;
use App\Modules\Rewards\Enums\DisputeOutcome;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Models\TestParticipation;

/**
 * Note de réputation d'un testeur (Q16) : calculée automatiquement selon une formule publique,
 * jamais à partir d'un avis personnel. Envoyer un rapport de bug ne fait jamais baisser la note.
 *
 *   note = 50
 *        + min(30, 6 × tests validés)
 *        + min(10, 2 × tests avec au moins un rapport)
 *        + min(10, mois d'ancienneté)
 *        − 10 × abandons décidés par le testeur
 *        − 15 × litiges perdus par le testeur
 *   bornée entre 0 et 100.
 */
class Reputation
{
    public const BASE = 50;

    /** @return array{score: int, counts: array<string, int>, points: array<string, int>} */
    public static function for(User $user): array
    {
        $participations = TestParticipation::query()
            ->whereHas('candidate', fn ($q) => $q->where('user_id', $user->id));

        $counts = [
            'tests_validated' => (clone $participations)->where('status', ParticipationStatus::Validated->value)->count(),
            'tests_with_reports' => (clone $participations)->has('reports')->count(),
            'months' => (int) floor($user->created_at->diffInMonths(now())),
            'abandons' => (clone $participations)->where('status', ParticipationStatus::Abandoned->value)->where('abandoned_by_tester', true)->count(),
            'disputes_lost' => Dispute::query()
                ->where('disputable_type', 'test_participation')
                ->where('respondent_id', $user->id)
                ->where('outcome', DisputeOutcome::InFavorOfOpener->value)
                ->count(),
        ];

        $points = [
            'base' => self::BASE,
            'tests_validated' => min(30, 6 * $counts['tests_validated']),
            'tests_with_reports' => min(10, 2 * $counts['tests_with_reports']),
            'months' => min(10, $counts['months']),
            'abandons' => -10 * $counts['abandons'],
            'disputes_lost' => -15 * $counts['disputes_lost'],
        ];

        return [
            'score' => max(0, min(100, array_sum($points))),
            'counts' => $counts,
            'points' => $points,
        ];
    }
}
