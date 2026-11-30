<?php

namespace App\Jobs;

use App\Mail\ConfirmNewsletter;
use App\Models\NewsletterSubscriber;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use SensitiveParameter;

/** Chiffré : la file d'attente ne doit pas contenir le jeton en clair. */
class SendNewsletterConfirmation implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public NewsletterSubscriber $subscriber,
        #[SensitiveParameter] public string $token,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [60, 300, 1800, 7200];
    }

    public function handle(): void
    {
        // État actuel en base : un lien remplacé, utilisé ou expiré n'est pas envoyé.
        $subscriber = $this->subscriber->fresh();

        if ($subscriber?->acceptsToken($this->token)) {
            Mail::to($subscriber->email)->send(new ConfirmNewsletter($subscriber, $this->token));
        }
    }
}
