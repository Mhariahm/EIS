<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ContactCategory: string implements HasLabel
{
    case Parent = 'parent';
    case Student = 'student';
    case Partner = 'partner';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Parent => 'Parent',
            self::Student => 'Futur élève',
            self::Partner => 'Partenaire',
            self::Other => 'Autre',
        };
    }

    /** Libellé du formulaire public. */
    public function publicLabel(): string
    {
        return match ($this) {
            self::Parent => 'Parent',
            self::Student => 'Future Student',
            self::Partner => 'Partner',
            self::Other => 'Other',
        };
    }
}
