<?php

namespace App\Filament\Resources\GradeLevels\Pages;

use App\Filament\Resources\GradeLevels\GradeLevelResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateGradeLevel extends CreateRecord
{
    // Pas de choix de langue ici : le contenu est créé en anglais, puis traduit.
    use Translatable;

    protected static string $resource = GradeLevelResource::class;
}
