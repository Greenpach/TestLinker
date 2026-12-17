<?php

namespace App\Modules\Catalog\Console;

use App\Modules\Catalog\Actions\AnonymizeExpiredCampaigns;
use Illuminate\Console\Command;

/** Conservation des données (Q11) : planifiée chaque nuit. */
class AnonymizeExpiredCampaignsCommand extends Command
{
    protected $signature = 'privacy:anonymize';

    protected $description = 'Anonymise les campagnes terminées depuis plus de 24 mois';

    public function handle(AnonymizeExpiredCampaigns $anonymize): int
    {
        $this->info($anonymize().' campagne(s) anonymisée(s).');

        return self::SUCCESS;
    }
}
