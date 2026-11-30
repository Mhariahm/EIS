<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ContactChannel: string implements HasLabel
{
    case WhatsApp = 'whatsapp';
    case Email = 'email';

    public function getLabel(): string
    {
        return match ($this) {
            self::WhatsApp => 'WhatsApp',
            self::Email => 'E-mail',
        };
    }
}
