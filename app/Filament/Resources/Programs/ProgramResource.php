<?php

namespace App\Filament\Resources\Programs;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Programs\Pages\CreateProgram;
use App\Filament\Resources\Programs\Pages\EditProgram;
use App\Filament\Resources\Programs\Pages\ListPrograms;
use App\Filament\Support\English;
use App\Filament\Support\ImageUpload;
use App\Models\Program;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class ProgramResource extends Resource
{
    use Translatable;

    protected static ?string $model = Program::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'programme';

    protected static ?string $pluralModelLabel = 'programmes';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('title')->label('Titre')->required(English::required())->maxLength(100),
            TextInput::make('slug')->label('Identifiant')->helperText('Lettres minuscules, chiffres et tirets. Exemple : english')->required()->maxLength(100)->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/')->unique(ignoreRecord: true),
            Textarea::make('excerpt')->label('Résumé')->required(English::required())->maxLength(300)->rows(3)->columnSpanFull(),
            Textarea::make('description')->label('Description détaillée')->helperText('Affichée quand on clique sur le programme.')->required(English::required())->maxLength(3000)->rows(6)->columnSpanFull(),
            TagsInput::make('features')->label('Points forts')->helperText('Appuyez sur Entrée après chaque point. 4 au maximum.')->nestedRecursiveRules(['max:40'])->rules(['max:4']),
            Select::make('icon')->label('Icône')->options(Program::ICONS)->required(),
            ImageUpload::make(Program::IMAGE, 'Image')->live()->columnSpanFull(),
            TextInput::make('image_alt')->label('Description de l\'image')->helperText('Lue aux personnes malvoyantes. À saisir dans chaque langue.')->required(English::required(fn (Get $get): bool => filled($get(Program::IMAGE))))->maxLength(200)->columnSpanFull(),
            Toggle::make('is_published')->label('Publier sur le site')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Titre'),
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
        return ['index' => ListPrograms::route('/'), 'create' => CreateProgram::route('/create'), 'edit' => EditProgram::route('/{record}/edit')];
    }
}
