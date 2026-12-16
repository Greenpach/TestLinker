<?php

namespace App\Support\StatusHistory;

use DomainException;

class InvalidTransition extends DomainException
{
    public static function between(string $entity, ?string $from, string $to): self
    {
        return new self(sprintf('Transition %s → %s is not allowed for %s.', $from ?? 'null', $to, $entity));
    }
}
