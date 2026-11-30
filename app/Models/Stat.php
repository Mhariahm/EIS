<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\PublishesTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

#[Fillable(['label', 'value', 'position', 'is_published'])]
class Stat extends Model
{
    use HasTranslations, LogsChanges, PublishesTranslations;

    /** @var array<int, string> */
    public array $translatable = ['label'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public static function requiredTranslations(): array
    {
        return ['label'];
    }
}
