<?php

namespace App\Models;

use App\Models\Concerns\HasProtectedImages;
use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

#[Fillable(['album_id', 'alt', 'caption', 'position'])]
class GalleryPhoto extends Model implements HasMedia
{
    use HasProtectedImages, HasTranslations, LogsChanges;

    public const IMAGE = 'photo';

    /** @var array<int, string> */
    public array $translatable = ['alt', 'caption'];

    public static function imageCollections(): array
    {
        return [self::IMAGE];
    }

    /** @return BelongsTo<GalleryAlbum, $this> */
    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'album_id');
    }

    /**
     * Photo décrite dans la langue affichée et dont la copie publique est prête.
     *
     * @param  Builder<GalleryPhoto>  $query
     */
    #[Scope]
    protected function visible(Builder $query, ?string $locale = null): void
    {
        $locale ??= app()->getLocale();

        $query->whereNotNull("alt->{$locale}")
            ->where("alt->{$locale}", '!=', '')
            ->whereHas('media', fn (Builder $query) => $query
                ->where('generated_conversions->card', true)
                ->where('generated_conversions->large', true));
    }
}
