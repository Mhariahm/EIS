<?php

namespace App\Filament\Resources\AcademicYears\Pages;

use App\Filament\Resources\AcademicYears\AcademicYearResource;
use App\Models\AcademicYear;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class EditAcademicYear extends EditRecord
{
    protected static string $resource = AcademicYearResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return AcademicYearResource::status($this->getRecord()).' – '.$this->getRecord()->campus->name
            .'. Enregistrez vos modifications avant de vérifier ou de publier.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('check')
                ->label('Vérifier')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color('gray')
                ->authorize('update')
                ->action(fn (AcademicYear $record) => $this->notifyProblems($record->refresh()) ?: Notification::make()
                    ->success()
                    ->title('Aucun problème : l\'année peut être publiée.')
                    ->send()),
            Action::make('publish')
                ->label('Publier')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->authorize('update')
                ->visible(fn (AcademicYear $record): bool => ! ($record->is_published && $record->is_current))
                ->requiresConfirmation()
                ->modalDescription('Cette année remplacera celle actuellement affichée pour ce campus.')
                ->action(function (AcademicYear $record): void {
                    if ($this->notifyProblems($record->refresh())) {
                        return;
                    }

                    try {
                        $record->publish();
                    } catch (DomainException $exception) {
                        Notification::make()->danger()->title('Publication impossible')->body($exception->getMessage())->persistent()->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Année publiée')
                        ->body($record->campus->is_published ? null : 'Elle apparaîtra quand son campus sera publié.')
                        ->send();
                }),
            Action::make('unpublish')
                ->label('Masquer')
                ->icon(Heroicon::OutlinedEyeSlash)
                ->color('danger')
                ->authorize('update')
                ->visible(fn (AcademicYear $record): bool => $record->is_published)
                ->requiresConfirmation()
                ->modalDescription('Si cette année est en ligne, le calendrier de ce campus disparaîtra du site.')
                ->action(function (AcademicYear $record): void {
                    $record->unpublish();
                    Notification::make()->success()->title('Année masquée')->send();
                }),
            Action::make('prepareNext')
                ->label('Préparer l\'année suivante')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->authorize('create')
                ->requiresConfirmation()
                ->modalDescription('Les trimestres et les dates seront copiés en brouillon et décalés d\'un an. Chaque date et chaque texte devront être vérifiés, surtout les fêtes islamiques.')
                ->action(function (AcademicYear $record): void {
                    try {
                        $next = $record->refresh()->prepareNext();
                    } catch (DomainException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title("Brouillon {$next->label} créé")->body('Vérifiez maintenant chaque date.')->send();
                    $this->redirect(AcademicYearResource::getUrl('edit', ['record' => $next]));
                }),
            DeleteAction::make(),
        ];
    }

    private function notifyProblems(AcademicYear $year): bool
    {
        $problems = $year->problems();

        if ($problems === []) {
            return false;
        }

        $shown = array_slice($problems, 0, 10);
        $body = implode('<br>', array_map(fn (string $problem): string => '• '.e($problem), $shown));

        if (count($problems) > count($shown)) {
            $body .= '<br>… et '.(count($problems) - count($shown)).' autre(s).';
        }

        Notification::make()
            ->danger()
            ->title(count($problems).' point(s) à corriger avant la publication')
            ->body(new HtmlString($body))
            ->persistent()
            ->send();

        return true;
    }
}
