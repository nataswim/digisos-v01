<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Application (PWA) : rappels du soir sur les téléphones (séances du lendemain, réponses aux convocations).
// Sur le serveur, une tâche cron doit lancer « php artisan schedule:run » chaque minute.
\Illuminate\Support\Facades\Schedule::command('cnbb:rappels-du-soir')->dailyAt('18:30')->timezone('Europe/Paris')->withoutOverlapping();
