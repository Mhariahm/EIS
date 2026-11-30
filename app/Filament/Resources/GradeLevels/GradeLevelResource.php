<?php

namespace App\Filament\Resources\GradeLevels;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\GradeLevels\Pages\CreateGradeLevel;
use App\Filament\Resources\GradeLevels\Pages\EditGradeLevel;
use App\Filament\Resources\GradeLevels\Pages\ListGradeLevels;
use App\Filament\Support\English;
use App\Models\Campus;
use App\Models\GradeLevel;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class GradeLevelResource extends Resource
{
    use Translatable;

    protected static ?string $model = GradeLevel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'École';

    protected static ?string $modelLabel = 'classe';

    protected static ?string $pluralModelLabel = 'classes';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('name')->label('Nom')->helperText('Exemple : Primary 1 – 6')->required(English::required())->maxLength(60),
            TextInput::make('subtitle')->label('Sous-titre')->maxLength(100),
            Textarea::make('description')->label('Description')->required(English::required())->maxLength(500)->rows(4)->columnSpanFull(),
            Select::make('campuses')
                ->label('Campus')
                ->helperText('La classe n\'apparaît que sur les campus choisis.')
                ->relationship('campuses', 'slug')
                ->getOptionLabelFromRecordUsing(fn (Campus $record): string => $record->name)
                ->multiple()
                ->preload()
                ->required(),
            Select::make('icon')->label('Icône')->options(GradeLevel::ICONS)->required(),
            Toggle::make('is_published')->label('Publier sur le site'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom'),
                TextColumn::make('campuses.name')->label('Campus')->badge()->color('gray'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->reorderable('position')
            ->defaultSort('position')
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGradeLevels::route('/'),
            'create' => CreateGradeLevel::route('/create'),
            'edit' => EditGradeLevel::route('/{record}/edit'),
        ];
    }
}
