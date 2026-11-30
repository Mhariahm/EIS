<?php

use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Schedule;

// Hébergement mutualisé : pas de worker permanent. La tâche cron traite la file
// (images et e-mails), puis s'arrête.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5);

// Supprime les données personnelles qui ont dépassé leur durée de conservation.
Schedule::command('model:prune', ['--model' => [ContactMessage::class, NewsletterSubscriber::class]])->daily();
Schedule::command('queue:prune-failed --hours=720')->daily();
