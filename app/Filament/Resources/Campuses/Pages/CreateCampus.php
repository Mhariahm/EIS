<?php

namespace App\Filament\Resources\Campuses\Pages;

use App\Filament\Resources\Campuses\CampusResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateCampus extends CreateRecord
{
    // Pas de choix de langue ici : le contenu est créé en anglais, puis traduit.
    use Translatable;

    protected static string $resource = CampusResource::class;
}
