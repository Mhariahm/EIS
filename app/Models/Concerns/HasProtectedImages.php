<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Images dont l'original reste privé.
 *
 * Une photo peut contenir des données cachées, dont sa position GPS. Seules les
 * copies WebP, recréées sans ces données, sont accessibles aux visiteurs.
 */
trait HasProtectedImages
{
    use InteractsWithMedia;

    /** @return array<int, string> */
    abstract public static function imageCollections(): array;

    public function registerMediaCollections(): void
    {
        foreach (static::imageCollections() as $collection) {
            $this->addMediaCollection($collection)
                ->useDisk('originals')
                ->storeConversionsOnDisk('public')
                ->singleFile()
                ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
        }
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')->fit(Fit::Crop, 800, 500)->format('webp');
        $this->addMediaConversion('large')->fit(Fit::Max, 1920, 1920)->format('webp');
    }

    /** Adresse de la copie WebP. Jamais celle de l'original, même si la copie n'est pas prête. */
    public function imageUrl(string $collection, string $conversion): ?string
    {
        $media = $this->getFirstMedia($collection);

        return $media?->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : null;
    }
}
