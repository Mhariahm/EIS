<?php

namespace App\Filament\Resources\AdmissionItems\Pages;

use App\Filament\Resources\AdmissionItems\AdmissionItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListAdmissionItems extends ListRecords
{
    use Translatable;

    protected static string $resource = AdmissionItemResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), CreateAction::make()];
    }
}
