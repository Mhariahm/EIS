<?php

use Illuminate\Support\Facades\Schedule;

// Hébergement mutualisé : pas de worker permanent. La tâche cron traite la file
// (images et, plus tard, e-mails), puis s'arrête.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5);
