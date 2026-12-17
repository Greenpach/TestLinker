<?php

namespace App\Modules\Catalog\Enums;

/**
 * Statuts d'une campagne (§7.5). La modération préalable est toujours active (décision Q7) :
 * une campagne passe obligatoirement par pending_moderation avant published.
 */
enum CampaignStatus: string
{
    case Draft = 'draft';
    case PendingModeration = 'pending_moderation';
    case Published = 'published';
    case RecruitmentFull = 'recruitment_full';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Suspended = 'suspended';
    case Archived = 'archived';

    /** Transitions autorisées : statut d'origine => statuts cibles. */
    public static function transitions(): array
    {
        return [
            'draft' => ['pending_moderation', 'archived'],
            'pending_moderation' => ['published', 'draft', 'archived'],
            // Une campagne publique modifiée repasse en modération (décision du 16/12/2026).
            'published' => ['recruitment_full', 'in_progress', 'suspended', 'pending_moderation'],
            'recruitment_full' => ['published', 'in_progress', 'suspended', 'pending_moderation'],
            'in_progress' => ['completed', 'suspended'],
            'completed' => ['archived'],
            'suspended' => ['published', 'archived'],
            'archived' => [],
        ];
    }

    /** Visibles dans le catalogue public. */
    public static function publicValues(): array
    {
        return [self::Published->value, self::RecruitmentFull->value, self::InProgress->value, self::Completed->value];
    }

    /** Comptent dans le quota de campagnes actives (décision Q8). */
    public static function activeValues(): array
    {
        return [self::PendingModeration->value, self::Published->value, self::RecruitmentFull->value, self::InProgress->value];
    }

    /**
     * Le propriétaire peut modifier le contenu d'un brouillon, ou d'une campagne publiée ou complète :
     * dans ce dernier cas, elle repasse en modération (requiresRemoderation).
     */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this->requiresRemoderation();
    }

    /** Modifier une campagne publique la renvoie en modération et la retire du catalogue. */
    public function requiresRemoderation(): bool
    {
        return $this === self::Published || $this === self::RecruitmentFull;
    }

    /**
     * Le recrutement est ouvert : publiée, ou complète avec liste d'attente autorisée (§7.5).
     * Les campagnes terminées, suspendues ou fermées n'acceptent aucune candidature (§6.3).
     */
    public function acceptsApplications(bool $waitlistEnabled): bool
    {
        return $this === self::Published || ($this === self::RecruitmentFull && $waitlistEnabled);
    }
}
