<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\PublishesTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Fillable(['slug', 'title', 'position', 'is_published'])]
class GalleryAlbum extends Model
{
    use HasTranslations, LogsChanges, PublishesTranslations;

    /** @var array<int, string> */
    public array $translatable = ['title'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public static function requiredTranslations(): array
    {
        return ['title'];
    }

    /** @return HasMany<GalleryPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class, 'album_id')->orderBy('position')->orderBy('id');
    }
}
