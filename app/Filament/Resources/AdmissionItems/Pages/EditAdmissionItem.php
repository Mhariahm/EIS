<?php

namespace App\Filament\Resources\AdmissionItems\Pages;

use App\Filament\Resources\AdmissionItems\AdmissionItemResource;
use App\Filament\Support\EditsTranslations;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;

class EditAdmissionItem extends EditRecord
{
    use EditsTranslations;

    protected static string $resource = AdmissionItemResource::class;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), DeleteAction::make()];
    }
}
