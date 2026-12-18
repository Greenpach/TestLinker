<?php

namespace App\Modules\Recruitment\Actions;

use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Notifications\CandidacyReceived;
use App\Modules\Recruitment\Notifications\CandidacyStatusChanged;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Support\StatusHistory\StatusHistory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Candidater à une campagne (§6.2). La campagne est verrouillée pendant toute l'opération :
 * la position dans la file et le statut (pending ou waitlisted) sont calculés sans conflit.
 */
class ApplyToCampaign
{
    public function __construct(private readonly RecruitmentLedger $ledger) {}

    public function __invoke(Campaign $campaign, User $user, ?string $testingEmail, ?int $deviceId): CampaignCandidate
    {
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['candidacy' => __('validation.candidacy_email_not_verified')]);
        }
        if ($campaign->isOwnedBy($user)) {
            throw ValidationException::withMessages(['candidacy' => __('validation.candidacy_own_campaign')]);
        }

        try {
            [$candidate, $moved] = DB::transaction(function () use ($campaign, $user, $testingEmail, $deviceId) {
                $campaign = $this->ledger->lockCampaign($campaign->id);

                if (! $campaign->acceptsApplications()) {
                    throw ValidationException::withMessages(['candidacy' => __('validation.candidacy_closed')]);
                }
                $countries = $campaign->countries();
                if ($countries !== [] && ! in_array($user->country_code, $countries, true)) {
                    throw ValidationException::withMessages(['candidacy' => __('validation.candidacy_country_not_targeted')]);
                }
                if (CampaignCandidate::query()->where('campaign_id', $campaign->id)->where('user_id', $user->id)->exists()) {
                    throw ValidationException::withMessages(['candidacy' => __('validation.candidacy_already_applied')]);
                }

                $full = $this->ledger->activeCount($campaign) >= $campaign->capacity;
                $status = $full ? CandidateStatus::Waitlisted : CandidateStatus::Pending;

                $candidate = new CampaignCandidate(['testing_email' => $testingEmail, 'device_id' => $deviceId]);
                $candidate->forceFill([
                    'campaign_id' => $campaign->id,
                    'user_id' => $user->id,
                    'status' => $status->value,
                    'queue_position' => (int) CampaignCandidate::query()->where('campaign_id', $campaign->id)->max('queue_position') + 1,
                    'consent_at' => now(),
                    'applied_at' => now(),
                ])->save();

                StatusHistory::create([
                    'entity_type' => $candidate->getMorphClass(),
                    'entity_id' => $candidate->id,
                    'from_status' => null,
                    'to_status' => $status->value,
                    'actor_id' => $user->id,
                ]);

                return [$candidate, $this->ledger->settle($campaign, $user)];
            });
        } catch (UniqueConstraintViolationException) {
            // Filet de sécurité : la contrainte UNIQUE(campaign_id, user_id) bloque le doublon.
            throw ValidationException::withMessages(['candidacy' => __('validation.candidacy_already_applied')]);
        }

        $campaign->owner()?->notify(new CandidacyReceived($candidate));
        CandidacyStatusChanged::sendMany($moved, 'waitlisted');

        return $candidate;
    }
}
