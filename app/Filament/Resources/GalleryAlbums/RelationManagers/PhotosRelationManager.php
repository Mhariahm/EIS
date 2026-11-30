<?php

namespace App\Filament\Resources\GalleryAlbums\RelationManagers;

use App\Filament\Support\ImageUpload;
use App\Models\GalleryPhoto;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'photos';

    protected static ?string $title = 'Photos';

    protected static ?string $modelLabel = 'photo';

    private const TEMPORARY_FOLDER = 'gallery-uploads';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('alt_en')->label('Description en anglais')->helperText('Obligatoire pour publier la photo. Lue aux personnes malvoyantes.')->maxLength(200),
            TextInput::make('alt_fr')->label('Description en français')->maxLength(200),
            TextInput::make('caption_en')->label('Légende en anglais')->helperText('N\'indiquez pas le nom d\'un élève sans autorisation.')->maxLength(200),
            TextInput::make('caption_fr')->label('Légende en français')->maxLength(200),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('Photo')
                    ->state(fn (GalleryPhoto $record): ?string => $record->imageUrl(GalleryPhoto::IMAGE, 'card')),
                TextColumn::make('alt')
                    ->label('Description')
                    ->state(fn (GalleryPhoto $record): ?string => $record->getTranslation('alt', 'en', false) ?: null)
                    ->placeholder('À compléter : photo masquée')
                    ->wrap(),
                IconColumn::make('ready')
                    ->label('Visible')
                    ->state(fn (GalleryPhoto $record): bool => filled($record->getTranslation('alt', 'en', false))
                        && $record->imageUrl(GalleryPhoto::IMAGE, 'large') !== null)
                    ->boolean(),
            ])
            ->reorderable('position')
            ->headerActions([$this->uploadAction()])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, GalleryPhoto $record): array => [
                        'alt_en' => $record->getTranslation('alt', 'en', false),
                        'alt_fr' => $record->getTranslation('alt', 'fr', false),
                        'caption_en' => $record->getTranslation('caption', 'en', false),
                        'caption_fr' => $record->getTranslation('caption', 'fr', false),
                    ])
                    ->using(function (GalleryPhoto $record, array $data): Model {
                        $record->update([
                            'alt' => ['en' => $data['alt_en'], 'fr' => $data['alt_fr']],
                            'caption' => ['en' => $data['caption_en'], 'fr' => $data['caption_fr']],
                        ]);

                        return $record;
                    }),
                DeleteAction::make(),
            ]);
    }

    private function uploadAction(): Action
    {
        return Action::make('upload')
            ->label('Ajouter des photos')
            ->authorize('create', GalleryPhoto::class)
            ->modalDescription('Chaque photo reste masquée tant que sa description n\'est pas remplie.')
            ->schema([
                FileUpload::make('files')
                    ->label('Photos')
                    ->helperText('20 photos au maximum. JPEG, PNG ou WebP, 5 Mo et 5000 × 5000 pixels par photo. Les originaux restent privés.')
                    ->disk('originals')
                    ->directory(self::TEMPORARY_FOLDER)
                    ->multiple()
                    ->maxFiles(20)
                    ->image()
                    ->previewable(false)
                    ->acceptedFileTypes(ImageUpload::TYPES)
                    ->maxSize(5 * 1024)
                    ->rule(Rule::dimensions()->maxWidth(5000)->maxHeight(5000))
                    ->required(),
                Checkbox::make('consent')
                    ->label('L\'école a l\'autorisation de publier ces photos, y compris celle des parents pour les élèves reconnaissables.')
                    ->accepted()
                    ->validationMessages(['accepted' => 'Vous devez confirmer cette autorisation pour ajouter les photos.']),
            ])
            ->action(function (array $data): void {
                $album = $this->getOwnerRecord();

                DB::transaction(function () use ($data, $album): void {
                    $position = (int) GalleryPhoto::where('album_id', $album->getKey())->max('position');

                    foreach ($data['files'] as $path) {
                        GalleryPhoto::create(['album_id' => $album->getKey(), 'position' => ++$position])
                            ->addMediaFromDisk($path, 'originals')
                            ->toMediaCollection(GalleryPhoto::IMAGE);
                    }
                });

                Storage::disk('originals')->delete($data['files']);
            })
            ->successNotificationTitle('Photos ajoutées. Complétez maintenant leur description.');
    }
}
