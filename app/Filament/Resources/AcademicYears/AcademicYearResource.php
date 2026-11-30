<?php

namespace App\Filament\Resources\AcademicYears;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\AcademicYears\Pages\CreateAcademicYear;
use App\Filament\Resources\AcademicYears\Pages\EditAcademicYear;
use App\Filament\Resources\AcademicYears\Pages\ListAcademicYears;
use App\Filament\Resources\AcademicYears\RelationManagers\EventsRelationManager;
use App\Filament\Resources\AcademicYears\RelationManagers\TermsRelationManager;
use App\Models\AcademicYear;
use App\Models\Campus;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class AcademicYearResource extends Resource
{
    protected static ?string $model = AcademicYear::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'École';

    protected static ?string $modelLabel = 'année scolaire';

    protected static ?string $pluralModelLabel = 'années scolaires';

    protected static ?string $navigationLabel = 'Calendrier';

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('campus_id')
                ->label('Campus')
                ->helperText('Ne peut plus être changé après la création.')
                ->relationship('campus', 'slug')
                ->getOptionLabelFromRecordUsing(fn (Campus $record): string => $record->name)
                ->preload()
                ->required()
                ->disabledOn('edit'),
            TextInput::make('label')
                ->label('Année')
                ->helperText('Exemple : 2026-2027')
                ->required()
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (! preg_match('/\A(20\d{2})-(20\d{2})\z/', (string) $value, $years) || (int) $years[2] !== (int) $years[1] + 1) {
                        $fail('Indiquez deux années qui se suivent, par exemple 2026-2027.');
                    }
                })
                ->unique(
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('campus_id', $get('campus_id')),
                ),
            DatePicker::make('starts_on')
                ->label('Premier jour')
                ->required()
                ->rule(fn (Get $get, ?AcademicYear $record): Closure => self::datesRule($get, $record)),
            DatePicker::make('ends_on')
                ->label('Dernier jour')
                ->helperText('Vacances de fin d\'année comprises.')
                ->required()
                ->after('starts_on'),
            Toggle::make('is_confirmed')
                ->label('Dates de l\'année vérifiées')
                ->default(true)
                ->accepted(fn (?AcademicYear $record): bool => $record?->is_published === true)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('Année'),
                TextColumn::make('campus.name')->label('Campus'),
                TextColumn::make('starts_on')->label('Début')->date('d/m/Y')->sortable(),
                TextColumn::make('ends_on')->label('Fin')->date('d/m/Y'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->state(fn (AcademicYear $record): string => self::status($record))
                    ->color(fn (string $state): string => $state === 'En ligne' ? 'success' : 'gray'),
            ])
            ->defaultSort('starts_on', 'desc')
            ->filters([
                SelectFilter::make('campus_id')
                    ->label('Campus')
                    ->options(fn (): array => Campus::all()->pluck('name', 'id')->all()),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function status(AcademicYear $year): string
    {
        return match (true) {
            ! $year->is_published => 'Brouillon',
            $year->is_current => 'En ligne',
            default => 'Archivée',
        };
    }

    public static function getRelations(): array
    {
        return [
            TermsRelationManager::class,
            EventsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcademicYears::route('/'),
            'create' => CreateAcademicYear::route('/create'),
            'edit' => EditAcademicYear::route('/{record}/edit'),
        ];
    }

    /** Une année ne chevauche pas une autre année du campus et contient toutes ses dates. */
    private static function datesRule(Get $get, ?AcademicYear $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
            $campus = $record?->campus_id ?? $get('campus_id');

            if (blank($campus) || blank($value) || blank($get('ends_on'))) {
                return;
            }

            $year = $record?->replicate() ?? new AcademicYear;
            $year->fill(['campus_id' => $campus, 'starts_on' => $value, 'ends_on' => $get('ends_on')]);
            $year->id = $record?->id;

            if ($year->overlapsAnotherYear()) {
                $fail('Cette année chevauche une autre année du même campus.');
            }

            foreach ($record ? [...$record->terms()->get(), ...$record->events()->get()] : [] as $entry) {
                if ($entry->starts_on->lt($year->starts_on) || ($entry->ends_on ?? $entry->starts_on)->gt($year->ends_on)) {
                    $fail('Des trimestres ou des dates du calendrier seraient en dehors de l\'année. Corrigez-les d\'abord.');

                    return;
                }
            }
        };
    }
}
