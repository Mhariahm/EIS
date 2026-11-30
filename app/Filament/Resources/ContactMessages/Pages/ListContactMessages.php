<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use App\Support\Csv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Exporter (CSV)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->authorize('export', ContactMessage::class)
                ->requiresConfirmation()
                ->modalDescription('Le fichier contiendra les messages affichés par la recherche et les filtres, avec leurs données personnelles. Gardez-le en lieu sûr et supprimez-le dès qu\'il n\'est plus utile. Cet export sera noté dans l\'historique.')
                ->action(function (): StreamedResponse {
                    $query = $this->getFilteredTableQuery()->with(['campus', 'handler']);

                    activity('exports')
                        ->causedBy(auth()->user())
                        ->event('exported')
                        ->withProperties(['rows' => $query->count()])
                        ->log('Export des messages de contact');

                    return Csv::download(
                        'messages',
                        ['Reçu le', 'Statut', 'Nom', 'E-mail', 'Téléphone', 'Profil', 'Campus', 'Moyen', 'Objet', 'Message', 'Responsable', 'Traité le'],
                        function () use ($query): iterable {
                            foreach ($query->reorder()->lazyById(200) as $message) {
                                yield [
                                    $message->created_at->format('d/m/Y H:i'),
                                    $message->status->getLabel(),
                                    $message->name,
                                    $message->email,
                                    $message->phone,
                                    $message->category->getLabel(),
                                    $message->campus?->name,
                                    $message->channel->getLabel(),
                                    $message->subject,
                                    $message->message,
                                    $message->handler?->name,
                                    $message->handled_at?->format('d/m/Y H:i'),
                                ];
                            }
                        },
                    );
                }),
        ];
    }
}
