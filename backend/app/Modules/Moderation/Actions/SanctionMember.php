<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Catalog\Actions\ChangeCampaignStatus;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Identity\Models\Role;
use App\Modules\Moderation\Models\AdminLog;
use App\Modules\Moderation\Models\Sanction;
use App\Modules\Moderation\Notifications\AccountStatusChanged;
use App\Modules\Moderation\Support\AccountStatus;
use App\Support\StatusHistory\StatusTransitioner;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Suspendre (jusqu'à une date, ou sans date) ou bannir un membre.
 * Le membre est déconnecté partout. Un bannissement suspend aussi ses campagnes visibles dans le catalogue.
 */
class SanctionMember
{
    public function __construct(
        private readonly StatusTransitioner $transitioner,
        private readonly ChangeCampaignStatus $changeCampaign,
    ) {}

    public function __invoke(User $actor, User $member, string $type, string $reason, ?CarbonInterface $until = null): Sanction
    {
        $this->guard($actor, $member);
        if ($type === Sanction::BAN) {
            $until = null;
        }

        $suspendedCampaigns = 0;
        $sanction = DB::transaction(function () use ($actor, $member, $type, $reason, $until, &$suspendedCampaigns) {
            $member = User::query()->lockForUpdate()->findOrFail($member->id);

            // Une nouvelle sanction remplace celle en cours (par exemple : prolonger une suspension, ou bannir).
            Sanction::query()->where('user_id', $member->id)->inForce()->update([
                'lifted_at' => now(), 'lifted_by' => $actor->id, 'lift_reason' => 'replaced',
            ]);

            $to = $type === Sanction::BAN ? User::STATUS_BANNED : User::STATUS_SUSPENDED;
            if ($member->status !== $to) {
                $this->transitioner->transition($member, $to, AccountStatus::transitions(), $actor, $reason);
            }

            $sanction = new Sanction;
            $sanction->forceFill([
                'user_id' => $member->id,
                'type' => $type,
                'reason' => $reason,
                'starts_at' => now(),
                'ends_at' => $until,
                'issued_by' => $actor->id,
            ])->save();

            if ($type === Sanction::BAN) {
                $suspendedCampaigns = $this->suspendCampaigns($member, $actor, $reason);
            }

            // Déconnexion immédiate sur tous les appareils.
            DB::table('sessions')->where('user_id', $member->id)->delete();

            AdminLog::record($actor, $type === Sanction::BAN ? 'user.banned' : 'user.suspended', $member, array_filter([
                'reason' => $reason,
                'until' => $until?->toIso8601ZuluString(),
                'campaigns_suspended' => $suspendedCampaigns ?: null,
            ]));

            return $sanction;
        });

        $member->notify(new AccountStatusChanged($type === Sanction::BAN ? 'banned' : 'suspended', $reason, $until));

        return $sanction;
    }

    /** Personne ne se sanctionne soi-même, et un administrateur ne peut pas être sanctionné (lui retirer son rôle d'abord). */
    private function guard(User $actor, User $member): void
    {
        if ($actor->is($member)) {
            throw ValidationException::withMessages(['user' => __('validation.sanction_self')]);
        }
        if ($member->hasRole(Role::ADMIN)) {
            throw ValidationException::withMessages(['user' => __('validation.sanction_admin')]);
        }
    }

    private function suspendCampaigns(User $member, User $actor, string $reason): int
    {
        $public = [CampaignStatus::Published->value, CampaignStatus::RecruitmentFull->value, CampaignStatus::InProgress->value];
        $campaigns = Campaign::query()
            ->whereHas('application', fn ($q) => $q->where('owner_id', $member->id))
            ->whereIn('status', $public)
            ->get();

        foreach ($campaigns as $campaign) {
            ($this->changeCampaign)($campaign, CampaignStatus::Suspended, $actor, $reason);
        }

        return $campaigns->count();
    }
}
