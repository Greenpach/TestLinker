<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Abonnements (lot 6) : paiements en attente, rappels et fins de période. Nécessite « php artisan schedule:work »
// en local, ou une tâche cron « * * * * * php artisan schedule:run » sur le serveur.
Schedule::command('billing:maintain')->hourly()->withoutOverlapping();

// Administration (lot 7) : fin des suspensions datées.
Schedule::command('moderation:lift-expired')->everyFifteenMinutes()->withoutOverlapping();

// Testeurs qui n'ont pas commencé (lot 9, décision Q5) : un rappel au développeur, jamais de libération automatique.
Schedule::command('testing:remind-inactive')->dailyAt('09:00')->withoutOverlapping();

// Conservation des données (lot 8, décision Q11) : anonymisation 24 mois après la fin des campagnes.
Schedule::command('privacy:anonymize')->dailyAt('03:30')->withoutOverlapping();
