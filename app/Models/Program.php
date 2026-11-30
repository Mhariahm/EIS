<?php

namespace App\Models;

use App\Models\Concerns\HasProtectedImages;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\PublishesTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

#[Fillable(['slug', 'title', 'excerpt', 'description', 'features', 'image_alt', 'icon', 'position', 'is_published'])]
class Program extends Model implements HasMedia
{
    use HasProtectedImages, HasTranslations, LogsChanges, PublishesTranslations;

    public const IMAGE = 'image';

    /** @var array<int, string> */
    public array $translatable = ['title', 'excerpt', 'description', 'features', 'image_alt'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public static function requiredTranslations(): array
    {
        return ['title', 'excerpt', 'description'];
    }

    public static function imageCollections(): array
    {
        return [self::IMAGE];
    }

    public const ICONS = [
        'fa-globe-americas' => 'Globe',
        'fa-language' => 'Langues',
        'fa-mosque' => 'Mosquée',
        'fa-book-open' => 'Livre',
        'fa-calculator' => 'Calculatrice',
        'fa-flask' => 'Sciences',
        'fa-graduation-cap' => 'Diplôme',
        'fa-palette' => 'Arts',
        'fa-futbol' => 'Sport',
        'fa-laptop-code' => 'Informatique',
    ];
}
