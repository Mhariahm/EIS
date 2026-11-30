<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscribeRequest;
use App\Models\NewsletterSubscriber;
use App\Support\Localization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Ouvrir un lien ne change jamais une inscription : il faut cliquer sur un bouton.
 * Certains antivirus ouvrent automatiquement les liens des e-mails.
 */
class NewsletterController extends Controller
{
    public function subscribe(SubscribeRequest $request): RedirectResponse
    {
        NewsletterSubscriber::subscribe($request->validated('newsletter_email'), app()->getLocale());

        // Même réponse dans tous les cas, pour ne pas révéler qui est abonné.
        return redirect()
            ->to(strtok(url()->previous(app(Localization::class)->homeUrl()), '#').'#newsletter')
            ->with('newsletter_status', true);
    }

    public function showConfirm(NewsletterSubscriber $subscriber, string $token): Response
    {
        return $this->page($subscriber->acceptsToken($token) ? 'confirm' : 'invalid');
    }

    public function confirm(NewsletterSubscriber $subscriber, string $token): Response
    {
        return $this->page($subscriber->confirm($token) ? 'confirmed' : 'invalid');
    }

    public function showUnsubscribe(NewsletterSubscriber $subscriber): Response
    {
        return $this->page($subscriber->unsubscribed_at === null ? 'unsubscribe' : 'unsubscribed');
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): Response
    {
        $subscriber->unsubscribe();

        return $this->page('unsubscribed');
    }

    private function page(string $state): Response
    {
        return response()
            ->view('pages.newsletter.status', compact('state'), $state === 'invalid' ? 410 : 200)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            // L'adresse contient un lien secret : elle n'est pas transmise aux autres sites.
            ->header('Referrer-Policy', 'same-origin');
    }
}
