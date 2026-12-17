<?php

namespace App\Modules\Testing\Enums;

/**
 * Statuts d'une participation (§6.5). Le début et la fin sont déclarés par le testeur,
 * la validation ou la contestation par le développeur : rien n'est vérifié auprès de Google ou d'Apple.
 */
enum ParticipationStatus: string
{
    case NotStarted = 'not_started';
    case Started = 'started';
    case FeedbackSubmitted = 'feedback_submitted';
    case Completed = 'completed';
    case Validated = 'validated';
    case Disputed = 'disputed';
    case Abandoned = 'abandoned';

    /** Transitions autorisées : statut d'origine => statuts cibles. */
    public static function transitions(): array
    {
        return [
            'not_started' => ['started', 'abandoned'],
            'started' => ['feedback_submitted', 'completed', 'abandoned'],
            'feedback_submitted' => ['completed', 'abandoned'],
            'completed' => ['validated', 'disputed'],
            'validated' => [],
            // La résolution d'une contestation arrive avec les litiges (lot 5).
            'disputed' => [],
            // Un testeur de nouveau sélectionné reçoit un nouveau lien : la participation repart de zéro.
            'abandoned' => ['not_started'],
        ];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Le testeur a déclaré la fin : la participation ne peut plus être abandonnée. */
    public function isFinished(): bool
    {
        return in_array($this, [self::Completed, self::Validated, self::Disputed], true);
    }

    /** Le testeur peut encore envoyer des rapports. */
    public function acceptsReports(): bool
    {
        return in_array($this, [self::Started, self::FeedbackSubmitted, self::Completed], true);
    }
}
