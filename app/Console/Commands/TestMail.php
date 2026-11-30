<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

#[Signature('eis:test-mail {address : Adresse qui recevra l\'e-mail de test}')]
#[Description('Envoie un e-mail de test avec la configuration actuelle')]
class TestMail extends Command
{
    public function handle(): int
    {
        $address = (string) $this->argument('address');

        if (Validator::make(['address' => $address], ['address' => 'required|email'])->fails()) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        try {
            Mail::raw('Cet e-mail confirme que le site peut envoyer des messages.', fn ($mail) => $mail
                ->to($address)
                ->subject('Test d\'envoi du site EIS'));
        } catch (Throwable $exception) {
            $this->error('Échec de l\'envoi. Vérifiez les réglages MAIL_* de .env.');
            report($exception);

            return self::FAILURE;
        }

        in_array(config('mail.default'), ['log', 'array'], true)
            ? $this->warn('Aucun e-mail réel n\'a été envoyé : MAIL_MAILER vaut « '.config('mail.default').' ».')
            : $this->info('E-mail remis au service d\'envoi. Vérifiez sa réception, y compris dans les indésirables.');

        return self::SUCCESS;
    }
}
