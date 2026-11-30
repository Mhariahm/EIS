<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditContactMessage extends EditRecord
{
    protected static string $resource = ContactMessageResource::class;

    protected static ?string $title = 'Message';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('retryNotification')
                ->label('Renvoyer l\'alerte')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->authorize('update')
                ->visible(fn (ContactMessage $record): bool => $record->notified_at === null && $record->notification_failed_at !== null)
                ->action(function (ContactMessage $record): void {
                    $record->forceFill(['notification_failed_at' => null])->saveQuietly();
                    $record->notifySchool();

                    $record->refresh()->notification_failed_at === null
                        ? Notification::make()->success()->title('Nouvel envoi demandé')->send()
                        : Notification::make()->danger()->title('L\'envoi n\'a pas pu être demandé')->send();
                }),
            DeleteAction::make(),
        ];
    }

    /**
     * Protection supplémentaire : seul le suivi peut être enregistré.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return array_intersect_key($data, array_flip(['status', 'handled_by']));
    }
}
