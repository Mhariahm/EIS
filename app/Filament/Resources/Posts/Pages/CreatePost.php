<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreatePost extends CreateRecord
{
    // Pas de choix de langue ici : le contenu est créé en anglais, puis traduit.
    use Translatable;

    protected static string $resource = PostResource::class;
}
