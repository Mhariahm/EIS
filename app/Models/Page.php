<?php

namespace App\Models;

use App\Models\Concerns\HasProtectedImages;
use App\Models\Concerns\LogsChanges;
use App\Support\ArticleHtml;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

/**
 * Textes d'une page à structure fixe, rangés par langue :
 * ['en' => ['title' => …], 'fr' => ['title' => …]].
 */
#[Fillable(['key', 'content', 'is_published'])]
class Page extends Model implements HasMedia
{
    use HasProtectedImages, LogsChanges;

    public const HOME = 'home';

    public const CALENDAR = 'calendar';

    public const ADMISSIONS = 'admissions';

    /** Pages que le secrétariat peut modifier. */
    public const SCHOOL = [self::CALENDAR, self::ADMISSIONS];

    public const HERO = 'hero';

    public const ABOUT = 'about';

    public const ADMISSIONS_IMAGE = 'admissions';

    /** Pages légales et libellés de leurs liens. */
    public const LEGAL = [
        'privacy' => 'Privacy Policy',
        'terms' => 'Terms of Service',
        'legal-notice' => 'Legal Notice',
    ];

    protected function casts(): array
    {
        return ['content' => 'array', 'is_published' => 'boolean'];
    }

    public static function imageCollections(): array
    {
        return [self::HERO, self::ABOUT, self::ADMISSIONS_IMAGE];
    }

    /** @return array<string, string> */
    public function translations(string $field): array
    {
        return array_filter(
            array_map(fn (mixed $texts) => $texts[$field] ?? null, $this->content ?? []),
            fn (mixed $text) => is_string($text) && trim($text) !== '',
        );
    }

    public function text(string $field): ?string
    {
        return $this->translations($field)[app()->getLocale()] ?? null;
    }

    public function safeHtml(string $field): string
    {
        return ArticleHtml::clean($this->text($field));
    }

    public function isPublic(): bool
    {
        return $this->is_published && filled($this->text('title')) && filled(strip_tags($this->safeHtml('body')));
    }
}
