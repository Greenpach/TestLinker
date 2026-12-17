<?php

namespace App\Modules\Rewards\Enums;

/** Décision d'un modérateur sur un litige, ou retrait par son auteur. */
enum DisputeOutcome: string
{
    case InFavorOfOpener = 'in_favor_of_opener';
    case InFavorOfRespondent = 'in_favor_of_respondent';
    case Withdrawn = 'withdrawn';

    /** @return list<string> Décisions possibles pour un modérateur. */
    public static function decisions(): array
    {
        return [self::InFavorOfOpener->value, self::InFavorOfRespondent->value];
    }
}
