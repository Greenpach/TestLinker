<?php

namespace App\Modules\Recruitment\Enums;

/**
 * Statuts d'une candidature (§6.1). console_added et link_sent sont utilisés à partir du lot 4.
 * Aucune promotion n'est automatique : seul le développeur sélectionne.
 */
enum CandidateStatus: string
{
    case Pending = 'pending';
    case Waitlisted = 'waitlisted';
    case Selected = 'selected';
    case ConsoleAdded = 'console_added';
    case LinkSent = 'link_sent';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    /** Transitions autorisées : statut d'origine => statuts cibles. */
    public static function transitions(): array
    {
        return [
            'pending' => ['selected', 'waitlisted', 'rejected', 'withdrawn'],
            'waitlisted' => ['selected', 'rejected', 'withdrawn'],
            'selected' => ['console_added', 'rejected', 'withdrawn'],
            'console_added' => ['link_sent', 'rejected', 'withdrawn'],
            'link_sent' => ['rejected', 'withdrawn'],
            // Retour sur un refus : uniquement par le développeur, avec un motif (Q3).
            'rejected' => ['waitlisted'],
            'withdrawn' => [],
        ];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** « Sélectionné actif » : ce nombre ne dépasse jamais la capacité (§6.1). */
    public static function activeValues(): array
    {
        return [self::Selected->value, self::ConsoleAdded->value, self::LinkSent->value];
    }

    /** Candidatures pas encore traitées par le développeur. */
    public static function awaitingValues(): array
    {
        return [self::Pending->value, self::Waitlisted->value];
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::activeValues(), true);
    }
}
