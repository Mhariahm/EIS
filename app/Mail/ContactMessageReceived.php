<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Texte simple uniquement : le visiteur ne peut y ajouter ni HTML ni lien masqué. */
class ContactMessageReceived extends Mailable
{
    use Queueable;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contactMessage->email, $this->contactMessage->name)],
            subject: 'Nouveau message du site : '.$this->contactMessage->subject,
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.contact-message');
    }
}
