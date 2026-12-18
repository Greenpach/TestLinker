<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Campaign;
use App\Support\Attachments\AttachmentStore;
use Illuminate\Support\Facades\DB;

/**
 * Anonymisation d'une campagne terminée depuis plus de 24 mois (décision Q11).
 *
 * Effacé : e-mails de test, liens et instructions privés, identifiants de démonstration, textes
 * libres des rapports, des litiges et des récompenses, messages, adresses IP des accès sensibles.
 * Gardé : la campagne publique, les statuts, les dates et les compteurs (statistiques et réputation).
 * Les comptes des membres ne sont pas touchés : chacun peut supprimer le sien à tout moment.
 */
class AnonymizeCampaign
{
    public const PLACEHOLDER_EMAIL = 'anonymise@invalid';

    public function __invoke(Campaign $campaign): void
    {
        DB::transaction(function () use ($campaign) {
            $candidateIds = DB::table('campaign_candidates')->where('campaign_id', $campaign->id)->pluck('id');
            $participationIds = DB::table('test_participations')->whereIn('campaign_candidate_id', $candidateIds)->pluck('id');
            $rewardIds = DB::table('reward_records')->whereIn('participation_id', $participationIds)->pluck('id');

            // Colonnes chiffrées : on passe par le modèle pour garder un contenu chiffré valide.
            $campaign->candidates()->each(function ($candidate) {
                $candidate->forceFill(['testing_email' => self::PLACEHOLDER_EMAIL, 'status_reason' => null, 'device_id' => null])->saveQuietly();
            });
            DB::table('test_invitations')->whereIn('campaign_candidate_id', $candidateIds)->update(['test_url' => encrypt('', false), 'instructions' => null]);
            DB::table('campaign_platforms')->where('campaign_id', $campaign->id)->update(['demo_credentials' => null]);

            DB::table('test_participations')->whereIn('id', $participationIds)->update(['status_reason' => null]);
            DB::table('test_reports')->whereIn('participation_id', $participationIds)->update([
                'features_tested' => null, 'description' => '', 'steps' => null, 'expected' => null,
                'actual' => null, 'suggestions' => null, 'developer_reply' => null,
            ]);
            DB::table('reward_records')->whereIn('id', $rewardIds)->update(['payment_note' => null, 'status_reason' => null]);
            DB::table('disputes')
                ->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('disputable_type', 'test_participation')->whereIn('disputable_id', $participationIds))
                    ->orWhere(fn ($q) => $q->where('disputable_type', 'reward_record')->whereIn('disputable_id', $rewardIds)))
                ->update(['reason' => '', 'response' => null, 'resolution' => null]);

            // Pièces jointes (lot 9) : lignes et fichiers supprimés.
            $reportIds = DB::table('test_reports')->whereIn('participation_id', $participationIds)->pluck('id');
            $disputeIds = DB::table('disputes')
                ->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('disputable_type', 'test_participation')->whereIn('disputable_id', $participationIds))
                    ->orWhere(fn ($q) => $q->where('disputable_type', 'reward_record')->whereIn('disputable_id', $rewardIds)))
                ->pluck('id');
            $attachments = DB::table('attachments')->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('attachable_type', 'test_report')->whereIn('attachable_id', $reportIds))
                ->orWhere(fn ($q) => $q->where('attachable_type', 'reward_record')->whereIn('attachable_id', $rewardIds))
                ->orWhere(fn ($q) => $q->where('attachable_type', 'dispute')->whereIn('attachable_id', $disputeIds)));
            $paths = (clone $attachments)->pluck('path');
            $attachments->delete();
            DB::afterCommit(fn () => AttachmentStore::deleteFiles($paths));

            $conversationIds = DB::table('conversations')->whereIn('campaign_candidate_id', $candidateIds)->pluck('id');
            DB::table('messages')->whereIn('conversation_id', $conversationIds)->update(['body' => '']);

            DB::table('sensitive_accesses')->where('subject_type', 'campaign_candidate')->whereIn('subject_id', $candidateIds)->update(['ip' => null]);

            $campaign->forceFill(['anonymized_at' => now()])->saveQuietly();
        });
    }
}
