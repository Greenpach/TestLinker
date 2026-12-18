<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Recruitment\Support\CampaignIndicators;
use Illuminate\Http\Request;

/**
 * Détail d'une campagne. Les informations réservées au propriétaire (motif de modération,
 * identifiants de démonstration, indicateurs complets) ne sont ajoutées que pour lui.
 */
class CampaignResource extends CampaignSummaryResource
{
    private bool $withDetails = false;

    /** Ajoute les indicateurs complémentaires (§11.4) pour le propriétaire. */
    public function withDetails(): static
    {
        $this->withDetails = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $isOwner = $this->isOwnedBy($request->user());

        $data = array_merge(parent::toArray($request), [
            'instructions' => $this->instructions,
            'version_to_test' => $this->version_to_test,
            'duration_days' => $this->duration_days,
            'target_devices' => $this->target_devices ?? [],
            'waitlist_enabled' => $this->waitlist_enabled,
            'testing_email_required' => $this->testingEmailRequired(),
            'platform_details' => $this->platforms->map(fn ($p) => [
                'platform' => $p->platform,
                'options' => (object) ($p->options ?? []),
            ])->values(),
            'reward' => $this->reward_enabled ? [
                'amount' => $this->reward_amount,
                'currency' => $this->reward_currency,
                'per_tester' => true,
                'conditions' => $this->reward_conditions,
                'payment_method' => $this->reward_payment_method,
                'payment_delay_days' => $this->reward_payment_delay_days,
            ] : null,
            'is_mine' => $isOwner,
            // Candidature du membre connecté à cette campagne (lot 3), sinon null.
            'my_candidacy' => $this->myCandidacy($request),
        ]);

        if ($isOwner) {
            $data['owner'] = [
                'moderation_note' => $this->moderation_note,
                'inactivity_reminder_days' => $this->inactivity_reminder_days,
                'compliance_accepted_at' => $this->compliance_accepted_at?->toIso8601ZuluString(),
                'demo_credentials' => $this->platforms->mapWithKeys(fn ($p) => [$p->platform => $p->demo_credentials])->filter()->all() ?: (object) [],
                'stats' => [
                    'applications' => $this->applications_count,
                    'waitlisted' => $this->waitlisted_count,
                    'selected' => $this->selected_count,
                    'console_added' => $this->console_added_count,
                    'link_sent' => $this->link_sent_count,
                    'started' => $this->started_count,
                    'completed' => $this->completed_count,
                ],
                // Indicateurs complémentaires (§11.4), seulement sur la fiche détaillée.
                'details' => $this->when($this->withDetails, fn () => CampaignIndicators::for($this->resource)),
            ];
        }

        return $data;
    }

    /** @return array{id: int, status: string}|null */
    private function myCandidacy(Request $request): ?array
    {
        $user = $request->user();
        if ($user === null) {
            return null;
        }
        $candidate = $this->resource->candidates()->where('user_id', $user->id)->first(['id', 'status']);

        return $candidate ? ['id' => $candidate->id, 'status' => $candidate->status] : null;
    }
}
