<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AdmissionItemType: string implements HasLabel
{
    case Step = 'step';
    case Document = 'document';
    case NextStep = 'next_step';

    public function getLabel(): string
    {
        return match ($this) {
            self::Step => 'Étape de l\'admission',
            self::Document => 'Document demandé',
            self::NextStep => 'Suite de l\'admission',
        };
    }
}
