<?php

namespace App\Jobs;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/** Prévient l'école d'un message déjà enregistré, avec plusieurs tentatives. */
class SendContactNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ContactMessage $contactMessage)
    {
        $this->afterCommit();
    }

    /** @return array<int, int> Attente avant chaque nouvelle tentative, en secondes */
    public function backoff(): array
    {
        return [60, 300, 1800, 7200];
    }

    public function handle(): void
    {
        $this->contactMessage->refresh();

        if ($this->contactMessage->notified_at !== null) {
            return;
        }

        $recipient = $this->contactMessage->recipient();

        if ($recipient === null) {
            throw new RuntimeException('Aucune adresse ne peut recevoir les messages de contact.');
        }

        Mail::to($recipient)->send(new ContactMessageReceived($this->contactMessage));

        $this->contactMessage->forceFill(['notified_at' => now(), 'notification_failed_at' => null])->saveQuietly();
    }

    public function failed(?Throwable $exception): void
    {
        $this->contactMessage->forceFill(['notification_failed_at' => now()])->saveQuietly();
    }
}
