<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\Concerns\HasProtectedImages;
use App\Models\Concerns\LogsChanges;
use App\Support\ArticleHtml;
use App\Support\DateRange;
use App\Support\Localization;
use App\Support\YouTube;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'category_id', 'type', 'slug', 'title', 'excerpt', 'body', 'image_alt',
    'event_starts_at', 'event_ends_at', 'event_location', 'youtube_id', 'is_featured', 'status', 'published_at',
])]
class Post extends Model implements HasMedia
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, HasProtectedImages, HasTranslations, LogsChanges;

    public const COVER = 'cover';

    /** @var array<int, string> */
    public array $translatable = ['title', 'excerpt', 'body', 'image_alt', 'event_location'];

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

        if ($locale === Localization::DEFAULT) {
            return;
        }

        // Traduction complète : catégorie et textes facultatifs remplis en anglais compris.
        $query->whereHas('category', fn (Builder $query) => $query
            ->whereNotNull("name->{$locale}")
            ->where("name->{$locale}", '!=', ''));

        foreach (['body', 'image_alt', 'event_location'] as $field) {
            $source = $field.'->'.Localization::DEFAULT;

            $query->where(fn (Builder $query) => $query
                ->whereNull($source)
                ->orWhere($source, '')
                ->orWhere(fn (Builder $query) => $query
                    ->whereNotNull("{$field}->{$locale}")
                    ->where("{$field}->{$locale}", '!=', '')));
        }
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

    public function coverUrl(string $conversion): ?string
    {
        return $this->imageUrl(self::COVER, $conversion);
    }

    /**
     * Date de l'événement, ou à défaut date de publication.
     */
    public function displayDate(): string
    {
        $start = $this->type === PostType::Event ? $this->event_starts_at : null;
        $start ??= $this->published_at ?? $this->created_at ?? now();
        $end = $this->type === PostType::Event ? $this->event_ends_at : null;

        return DateRange::medium($start, $end);
    }

    public static function imageCollections(): array
    {
        return [self::COVER];
    }
}
