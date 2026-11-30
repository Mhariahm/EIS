<?php

namespace App\Filament\Resources\GalleryAlbums;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\GalleryAlbums\Pages\CreateGalleryAlbum;
use App\Filament\Resources\GalleryAlbums\Pages\EditGalleryAlbum;
use App\Filament\Resources\GalleryAlbums\Pages\ListGalleryAlbums;
use App\Filament\Resources\GalleryAlbums\RelationManagers\PhotosRelationManager;
use App\Filament\Support\English;
use App\Models\GalleryAlbum;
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

class GalleryAlbumResource extends Resource
{
    use Translatable;

    protected static ?string $model = GalleryAlbum::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'album';

    protected static ?string $pluralModelLabel = 'albums';

    protected static ?string $navigationLabel = 'Galerie';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('title')->label('Titre')->required(English::required())->maxLength(100),
            TextInput::make('slug')->label('Identifiant')->helperText('Lettres minuscules, chiffres et tirets. Exemple : fete-de-fin-annee')->required()->maxLength(100)->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/')->unique(ignoreRecord: true),
            Toggle::make('is_published')->label('Publier sur le site')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Titre'),
                TextColumn::make('photos_count')->label('Photos')->counts('photos'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->reorderable('position')
            ->defaultSort('position')
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [PhotosRelationManager::class, ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListGalleryAlbums::route('/'), 'create' => CreateGalleryAlbum::route('/create'), 'edit' => EditGalleryAlbum::route('/{record}/edit')];
    }
}
