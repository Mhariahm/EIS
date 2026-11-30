<?php

namespace App\Filament\Resources\AdmissionItems\Pages;

use App\Filament\Resources\AdmissionItems\AdmissionItemResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateAdmissionItem extends CreateRecord
{
    // Pas de choix de langue ici : le contenu est créé en anglais, puis traduit.
    use Translatable;

    protected static string $resource = AdmissionItemResource::class;
}
