<?php

namespace App\Filament\Resources\Programs\Pages;

use App\Filament\Resources\Programs\ProgramResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateProgram extends CreateRecord
{
    // Pas de choix de langue ici : le contenu est créé en anglais, puis traduit.
    use Translatable;

    protected static string $resource = ProgramResource::class;
}
