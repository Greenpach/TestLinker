<?php

namespace App\Modules\Moderation\Console;

use App\Modules\Moderation\Actions\LiftExpiredSanctions;
use Illuminate\Console\Command;

/** Rétablit les membres dont la suspension datée est terminée (planifiée toutes les 15 minutes). */
class LiftExpiredSanctionsCommand extends Command
{
    protected $signature = 'moderation:lift-expired';

    protected $description = 'Lève les suspensions arrivées à leur date de fin';

    public function handle(LiftExpiredSanctions $lift): int
    {
        $this->info($lift().' suspension(s) levée(s).');

        return self::SUCCESS;
    }
}
