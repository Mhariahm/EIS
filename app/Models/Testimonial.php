<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\PublishesTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

#[Fillable(['quote', 'author_name', 'author_role', 'position', 'is_published'])]
class Testimonial extends Model
{
    use HasTranslations, LogsChanges, PublishesTranslations;

    /** @var array<int, string> */
    public array $translatable = ['quote', 'author_role'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public static function requiredTranslations(): array
    {
        return ['quote'];
    }
}
