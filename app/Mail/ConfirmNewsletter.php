<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use App\Support\Localization;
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
        $locale = array_key_exists($subscriber->locale, Localization::LOCALES) ? $subscriber->locale : Localization::DEFAULT;
        $this->locale($locale);
        $this->url = app(Localization::class)->route('newsletter.confirm', ['subscriber' => $subscriber->getKey(), 'token' => $token], $locale);
        $this->school = app(Site::class)->name();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Please confirm your subscription - :school', ['school' => $this->school]));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.confirm-newsletter');
    }
}
