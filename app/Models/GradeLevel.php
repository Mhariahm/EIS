<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\PublishesTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

#[Fillable(['name', 'subtitle', 'description', 'icon', 'position', 'is_published'])]
class GradeLevel extends Model
{
    use HasTranslations, LogsChanges, PublishesTranslations;

    public const ICONS = [
        'fa-seedling' => 'Jeune pousse',
        'fa-pencil-alt' => 'Crayon',
        'fa-book-reader' => 'Lecture',
        'fa-user-graduate' => 'Diplômé',
        'fa-child' => 'Enfant',
        'fa-school' => 'École',
    ];

    /** @var array<int, string> */
    public array $translatable = ['name', 'subtitle', 'description'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public static function requiredTranslations(): array
    {
        return ['name', 'description'];
    }

    /** @return BelongsToMany<Campus, $this> */
    public function campuses(): BelongsToMany
    {
        return $this->belongsToMany(Campus::class);
    }
}
