<?php

namespace App\Modules\Testing\Actions;

use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Recruitment\Enums\CandidateStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Enums\ParticipationStatus;
use App\Modules\Testing\Notifications\DeveloperUpdate;

/**
 * Décision Q5 (§8.3) : quand un testeur n'a pas déclaré le début du test N jours après l'envoi du lien
 * (N réglable par campagne, 7 par défaut), le développeur reçoit un rappel, une seule fois.
 * La place n'est JAMAIS libérée automatiquement : le développeur décide.
 */
class RemindInactiveTesters
{
    public function __invoke(): int
    {
        $sent = 0;
        CampaignCandidate::query()
            ->where('status', CandidateStatus::LinkSent->value)
            ->whereNull('inactivity_reminded_at')
            ->whereHas('campaign', fn ($q) => $q->whereIn('status', [
                CampaignStatus::Published->value, CampaignStatus::RecruitmentFull->value, CampaignStatus::InProgress->value,
            ]))
            ->where(fn ($q) => $q->doesntHave('participation')
                ->orWhereHas('participation', fn ($p) => $p->where('status', ParticipationStatus::NotStarted->value)))
            ->with(['campaign', 'currentInvitation'])
            ->chunkById(200, function ($candidates) use (&$sent) {
                foreach ($candidates as $candidate) {
                    $sentAt = $candidate->currentInvitation?->sent_at;
                    if ($sentAt === null || $sentAt->gt(now()->subDays($candidate->campaign->inactivity_reminder_days))) {
                        continue;
                    }
                    $candidate->forceFill(['inactivity_reminded_at' => now()])->saveQuietly();
                    $candidate->campaign->owner()?->notify(new DeveloperUpdate($candidate, 'inactive'));
                    $sent++;
                }
            });

        return $sent;
    }
}
