<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PostType: string implements HasLabel
{
    case News = 'news';
    case Event = 'event';
    case Video = 'video';

    public function getLabel(): string
    {
        return match ($this) {
            self::News => 'Actualité',
            self::Event => 'Événement',
            self::Video => 'Vidéo',
        };
    }
}
