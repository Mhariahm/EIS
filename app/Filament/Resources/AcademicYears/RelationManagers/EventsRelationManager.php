<?php

namespace App\Filament\Resources\AcademicYears\RelationManagers;

use App\Enums\CalendarEventType;
use App\Enums\HolidayCategory;
use App\Filament\Support\TranslatedRecord;
use App\Models\AcademicTerm;
use App\Models\CalendarEvent;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class EventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    protected static ?string $title = 'Dates du calendrier';

    protected static ?string $modelLabel = 'date';

    public function form(Schema $schema): Schema
    {
        $year = $this->getOwnerRecord();
        $isHoliday = fn (Get $get): bool => self::typeOf($get) === CalendarEventType::Holiday;

        return $schema->components([
            Select::make('type')
                ->label('Type')
                ->options(CalendarEventType::class)
                ->required()
                ->live(),
            Select::make('category')
                ->label('Catégorie')
                ->options(HolidayCategory::class)
                ->visible($isHoliday)
                ->required($isHoliday),
            TextInput::make('title.en')->label('Titre en anglais')->required()->maxLength(120),
            TextInput::make('title.fr')->label('Titre en français')->maxLength(120),
            Textarea::make('description.en')->label('Description en anglais')->maxLength(500)->rows(3),
            Textarea::make('description.fr')->label('Description en français')->maxLength(500)->rows(3),
            DatePicker::make('starts_on')
                ->label('Début')
                ->helperText('Deux jours qui ne se suivent pas : créez deux dates.')
                ->required()
                ->minDate($year->starts_on)
                ->maxDate($year->ends_on),
            DatePicker::make('ends_on')
                ->label('Fin')
                ->helperText('Vide si la date ne dure qu\'un jour.')
                ->afterOrEqual('starts_on')
                ->maxDate($year->ends_on),
            Select::make('academic_term_id')
                ->label('Trimestre')
                ->helperText('Pour l\'afficher aussi dans un trimestre.')
                ->options(fn (): array => $year->terms()->get()
                    ->mapWithKeys(fn (AcademicTerm $term): array => [$term->id => $term->getTranslation('name', 'en')])
                    ->all()),
            Toggle::make('is_tentative')
                ->label('Date provisoire')
                ->helperText('Par exemple, une fête qui dépend de la lune. « Tentative date » s\'affiche sur le site.'),
            Toggle::make('is_confirmed')
                ->label('Dates et textes vérifiés')
                ->default(true)
                ->accepted(fn (): bool => $year->refresh()->is_published),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('starts_on')->label('Début')->date('d/m/Y'),
                TextColumn::make('ends_on')->label('Fin')->date('d/m/Y'),
                TextColumn::make('type')->label('Type')->badge()->color('gray'),
                TextColumn::make('title')->label('Titre')->state(fn (CalendarEvent $record): string => $record->getTranslation('title', 'en'))->wrap(),
                IconColumn::make('is_confirmed')->label('Vérifiée')->boolean(),
            ])
            ->defaultPaginationPageOption(50)
            ->filters([
                SelectFilter::make('type')->label('Type')->options(CalendarEventType::class),
                TernaryFilter::make('is_confirmed')->label('Vérifiée'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([TranslatedRecord::editAction(), DeleteAction::make()]);
    }

    private static function typeOf(Get $get): ?CalendarEventType
    {
        $type = $get('type');

        return $type instanceof CalendarEventType ? $type : CalendarEventType::tryFrom((string) $type);
    }
}
