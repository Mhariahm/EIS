<?php

namespace App\Filament\Support;

use Closure;
use Filament\Schemas\Components\Utilities\Get;

class English
{
    /** Rend un champ obligatoire en anglais seulement, et si la condition est remplie. */
    public static function required(?Closure $condition = null): Closure
    {
        return fn (Get $get, mixed $livewire): bool => (! method_exists($livewire, 'isCheckingEnglish') || $livewire->isCheckingEnglish())
            && ($condition === null || $condition($get));
    }
}
