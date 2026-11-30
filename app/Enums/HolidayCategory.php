<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum HolidayCategory: string implements HasLabel
{
    case Islamic = 'islamic';
    case National = 'national';

    public function getLabel(): string
    {
        return match ($this) {
            self::Islamic => 'Fête islamique',
            self::National => 'Fête nationale ou chrétienne',
        };
    }

    public function heading(): string
    {
        return match ($this) {
            self::Islamic => __('Islamic Holidays'),
            self::National => __('National & Christian Holidays'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Islamic => 'fa-moon',
            self::National => 'fa-sun',
        };
    }
}
