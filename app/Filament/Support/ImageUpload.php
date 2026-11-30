<?php

namespace App\Filament\Support;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Validation\Rule;

class ImageUpload
{
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public static function make(string $collection, string $label): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($collection)
            ->label($label)
            ->helperText('JPEG, PNG ou WebP, 5 Mo et 5000 × 5000 pixels au maximum. L\'original reste privé. Sa copie apparaît sur le site après une minute environ.')
            ->collection($collection)
            // L'original est privé ; seules les copies WebP sont publiques.
            ->disk('originals')
            ->conversionsDisk('public')
            ->conversion('card')
            ->visibility('public')
            ->image()
            ->acceptedFileTypes(self::TYPES)
            ->maxSize(5 * 1024)
            ->rule(Rule::dimensions()->maxWidth(5000)->maxHeight(5000));
    }
}
