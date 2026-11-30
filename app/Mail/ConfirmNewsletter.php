<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use App\Support\Site;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use SensitiveParameter;

class ConfirmNewsletter extends Mailable
{
    public string $url;

    public string $school;

    public function __construct(NewsletterSubscriber $subscriber, #[SensitiveParameter] string $token)
    {
        $this->url = route('newsletter.confirm', ['subscriber' => $subscriber->getKey(), 'token' => $token]);
        $this->school = app(Site::class)->name();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Please confirm your subscription - {$this->school}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.confirm-newsletter');
    }
}
