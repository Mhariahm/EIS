<?php

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use App\Support\Csv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Exporter les abonnés (CSV)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->authorize('export', NewsletterSubscriber::class)
                ->requiresConfirmation()
                ->modalDescription('Le fichier contient uniquement les abonnés actifs. Faites un nouvel export avant chaque campagne, pour ne pas écrire aux personnes désinscrites. Ajoutez à chaque e-mail le lien de désinscription personnel. Cet export sera noté dans l\'historique.')
                ->action(function (): StreamedResponse {
                    $query = NewsletterSubscriber::query()->active();

                    activity('exports')
                        ->causedBy(auth()->user())
                        ->event('exported')
                        ->withProperties(['rows' => $query->count()])
                        ->log('Export des abonnés à la newsletter');

                    return Csv::download(
                        'abonnes',
                        ['E-mail', 'Langue', 'Confirmé le', 'Lien de désinscription'],
                        function () use ($query): iterable {
                            foreach ($query->lazyById(200) as $subscriber) {
                                yield [
                                    $subscriber->email,
                                    $subscriber->locale,
                                    $subscriber->confirmed_at->format('d/m/Y H:i'),
                                    $subscriber->unsubscribeUrl(),
                                ];
                            }
                        },
                    );
                }),
        ];
    }
}
