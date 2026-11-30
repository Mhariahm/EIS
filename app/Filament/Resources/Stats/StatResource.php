<?php

namespace App\Filament\Resources\Stats;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Stats\Pages\CreateStat;
use App\Filament\Resources\Stats\Pages\EditStat;
use App\Filament\Resources\Stats\Pages\ListStats;
use App\Filament\Support\English;
use App\Models\Stat;
use BackedEnum;
use Filament\Actions\EditAction;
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

class StatResource extends Resource
{
    use Translatable;

    protected static ?string $model = Stat::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'chiffre clé';

    protected static ?string $pluralModelLabel = 'chiffres clés';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('value')->label('Valeur')->helperText('Exemple : 500+')->required()->maxLength(20),
            TextInput::make('label')->label('Libellé')->helperText('Exemple : Students')->required(English::required())->maxLength(40),
            Toggle::make('is_published')->label('Publier sur le site')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('value')->label('Valeur'),
                TextColumn::make('label')->label('Libellé'),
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
        return ['index' => ListStats::route('/'), 'create' => CreateStat::route('/create'), 'edit' => EditStat::route('/{record}/edit')];
    }
}
