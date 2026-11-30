<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Support\ArticleHtml;
use App\Support\YouTube;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'category_id', 'type', 'slug', 'title', 'excerpt', 'body', 'image_alt',
    'event_starts_at', 'event_ends_at', 'youtube_id', 'is_featured', 'status', 'published_at',
])]
class Post extends Model implements HasMedia
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, HasTranslations, InteractsWithMedia, LogsActivity;

    public const COVER = 'cover';

    public const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @var array<int, string> */
    public array $translatable = ['title', 'excerpt', 'body', 'image_alt'];

    protected $attributes = [
        'status' => 'draft',
        'is_featured' => false,
    ];

    protected static function booted(): void
    {
        static::creating(function (Post $post) {
            $post->author_id ??= auth()->id();
        });

        static::saving(function (Post $post) {
            if ($post->status === PostStatus::Published) {
                $post->published_at ??= now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'status' => PostStatus::class,
            'is_featured' => 'boolean',
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<NewsCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class, 'category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Seule règle de publication du site : statut publié, date passée
     * et traduction complète dans la langue demandée.
     *
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function published(Builder $query, ?string $locale = null): void
    {
        $locale ??= app()->getLocale();

        $query->where('status', PostStatus::Published)
            ->where('published_at', '<=', now())
            ->whereNotNull("title->{$locale}")->where("title->{$locale}", '!=', '')
            ->whereNotNull("excerpt->{$locale}")->where("excerpt->{$locale}", '!=', '')
            ->where(fn (Builder $query) => $query
                ->where('type', PostType::Video)
                ->orWhere(fn (Builder $query) => $query
                    ->whereNotNull("body->{$locale}")
                    ->where("body->{$locale}", '!=', '')));
    }

    public function isScheduled(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at?->isFuture() === true;
    }

    public function safeBody(): string
    {
        return ArticleHtml::clean($this->body);
    }

    public function videoUrl(): ?string
    {
        return $this->type === PostType::Video && YouTube::isValidId($this->youtube_id)
            ? YouTube::embedUrl($this->youtube_id)
            : null;
    }

    /**
     * Version WebP si elle est prête, sinon image d'origine.
     */
    public function coverUrl(string $conversion): ?string
    {
        return $this->getFirstMedia(self::COVER)?->getAvailableUrl([$conversion]);
    }

    /**
     * Date de l'événement, ou à défaut date de publication.
     */
    public function displayDate(): string
    {
        $start = $this->type === PostType::Event ? $this->event_starts_at : null;
        $start ??= $this->published_at ?? $this->created_at ?? now();
        $end = $this->type === PostType::Event ? $this->event_ends_at : null;

        if ($end === null || $end->isSameDay($start)) {
            return $start->translatedFormat('F j, Y');
        }

        return $start->translatedFormat('F j, Y').' – '.$end->translatedFormat('F j, Y');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER)
            ->singleFile()
            ->acceptsMimeTypes(self::IMAGE_TYPES);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')->fit(Fit::Crop, 800, 500)->format('webp');
        $this->addMediaConversion('large')->fit(Fit::Max, 1600, 1600)->format('webp');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            // Valeurs brutes : sans cela, seule la langue affichée serait comparée.
            ->useAttributeRawValues($this->translatable)
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
