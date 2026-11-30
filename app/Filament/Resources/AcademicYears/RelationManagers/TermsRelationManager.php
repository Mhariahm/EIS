<?php

namespace App\Filament\Resources\AcademicYears\RelationManagers;

use App\Filament\Support\TranslatedRecord;
use App\Models\AcademicTerm;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TermsRelationManager extends RelationManager
{
    protected static string $relationship = 'terms';

    protected static ?string $title = 'Trimestres';

    protected static ?string $modelLabel = 'trimestre';

    public function form(Schema $schema): Schema
    {
        $year = $this->getOwnerRecord();

        return $schema->components([
            TextInput::make('name.en')->label('Nom en anglais')->helperText('Exemple : First Term')->required()->maxLength(60),
            TextInput::make('name.fr')->label('Nom en français')->maxLength(60),
            DatePicker::make('starts_on')
                ->label('Début')
                ->required()
                ->minDate($year->starts_on)
                ->maxDate($year->ends_on)
                ->rule(fn (Get $get, ?AcademicTerm $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record, $year): void {
                    $overlap = filled($value) && filled($get('ends_on')) && AcademicTerm::where('academic_year_id', $year->id)
                        ->whereKeyNot($record?->id)
                        ->whereDate('starts_on', '<=', $get('ends_on'))
                        ->whereDate('ends_on', '>=', $value)
                        ->exists();

                    if ($overlap) {
                        $fail('Ce trimestre chevauche un autre trimestre.');
                    }
                }),
            DatePicker::make('ends_on')
                ->label('Fin')
                ->required()
                ->after('starts_on')
                ->maxDate($year->ends_on),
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
                TextColumn::make('name')->label('Nom')->state(fn (AcademicTerm $record): string => $record->getTranslation('name', 'en')),
                TextColumn::make('starts_on')->label('Début')->date('d/m/Y'),
                TextColumn::make('ends_on')->label('Fin')->date('d/m/Y'),
                IconColumn::make('is_confirmed')->label('Vérifié')->boolean(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([TranslatedRecord::editAction(), DeleteAction::make()]);
    }
}
