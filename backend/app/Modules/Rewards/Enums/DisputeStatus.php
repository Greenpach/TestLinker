<?php

namespace App\Modules\Rewards\Enums;

/** Un litige est ouvert, puis tranché par un modérateur ou retiré par son auteur. */
enum DisputeStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Withdrawn = 'withdrawn';

    public static function transitions(): array
    {
        return [
            'open' => ['resolved', 'withdrawn'],
            'resolved' => [],
            'withdrawn' => [],
        ];
    }
}
