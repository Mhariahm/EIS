<?php

namespace App\Filament\Resources\GalleryAlbums\Pages;

use App\Filament\Resources\GalleryAlbums\GalleryAlbumResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateGalleryAlbum extends CreateRecord
{
    // Pas de choix de langue ici : le contenu est créé en anglais, puis traduit.
    use Translatable;

    protected static string $resource = GalleryAlbumResource::class;
}
