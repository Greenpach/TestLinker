<?php

namespace App\Modules\Testing\Console;

use App\Modules\Testing\Actions\RemindInactiveTesters;
use Illuminate\Console\Command;

/** Rappelle aux développeurs les testeurs qui n'ont pas commencé (planifiée chaque jour). */
class RemindInactiveTestersCommand extends Command
{
    protected $signature = 'testing:remind-inactive';

    protected $description = 'Prévient les développeurs des testeurs qui n\'ont pas commencé après le délai de la campagne';

    public function handle(RemindInactiveTesters $remind): int
    {
        $this->info($remind().' rappel(s) envoyé(s).');

        return self::SUCCESS;
    }
}
