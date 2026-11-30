<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\AdmissionItem;
use App\Models\GalleryAlbum;
use App\Models\GradeLevel;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Langues des pages publiques.
 *
 * Les menus, le choix de langue, les liens hreflang et le sitemap utilisent
 * tous isComplete() : ils ne peuvent donc pas mener à une page masquée.
 */
class Localization
{
    public const DEFAULT = 'en';

    /** Langue => [nom, code Open Graph] */
    public const LOCALES = [
        'en' => ['English', 'en_US'],
        'fr' => ['Français', 'fr_FR'],
    ];

    /** Pages qui existent dans chaque langue. */
    public const PAGES = [
        'home', 'academic-calendar', 'admissions', 'news.index', 'news.show',
        'gallery.index', 'gallery.show', 'legal',
    ];

    /** @var array<string, bool> */
    private array $complete = [];

    public function __construct(
        private readonly Request $request,
        private readonly Site $site,
        private readonly TranslationAudit $audit,
    ) {}

    /** @param array<string, mixed> $parameters */
    public function route(string $name, array $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route(($locale === self::DEFAULT ? '' : $locale.'.').$name, $parameters);
    }

    /** Accueil dans la langue affichée ou, s'il vient d'être masqué, en anglais. */
    public function homeUrl(): string
    {
        return $this->route('home', [], $this->isAccessible('home') ? null : self::DEFAULT);
    }

    /** Nom de la route sans sa langue. */
    public function baseName(?string $name): ?string
    {
        foreach (array_keys(self::LOCALES) as $locale) {
            if ($name !== null && str_starts_with($name, $locale.'.')) {
                return Str::after($name, $locale.'.');
            }
        }

        return $name;
    }

    public function isCurrent(string $name): bool
    {
        return $this->baseName($this->request->route()?->getName()) === $name;
    }

    /** L'anglais est toujours accessible ; une autre langue doit être complète. */
    public function isAccessible(string $name, array $parameters = [], ?string $locale = null): bool
    {
        $locale ??= app()->getLocale();

        return $locale === self::DEFAULT || $this->isComplete($name, $parameters, $locale);
    }

    /**
     * La page a un contenu et tous ses textes existent dans cette langue.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function isComplete(string $name, array $parameters, string $locale): bool
    {
        $key = $locale.'|'.$name.'|'.json_encode($parameters);

        return $this->complete[$key] ??= in_array($name, self::PAGES, true)
            && array_key_exists($locale, self::LOCALES)
            && $this->hasContent($name, $parameters, $locale)
            && ($locale === self::DEFAULT || $this->audit->isComplete($name, $locale));
    }

    /** @param array<string, mixed> $parameters */
    private function hasContent(string $name, array $parameters, string $locale): bool
    {
        return match ($name) {
            'home' => true,
            'academic-calendar' => AcademicYear::query()->visible($locale)->exists(),
            'admissions' => filled($this->page(Page::ADMISSIONS)->text('intro_body', $locale))
                || GradeLevel::query()->published($locale)->whereHas('campuses', fn ($query) => $query->published($locale))->exists()
                || AdmissionItem::query()->published($locale)->exists(),
            'news.index' => Post::query()->published($locale)->exists(),
            'news.show' => Post::query()->published($locale)->where('slug', $parameters['slug'] ?? '')->exists(),
            'gallery.index' => $this->albums($locale)->exists(),
            'gallery.show' => $this->albums($locale)->where('slug', $parameters['slug'] ?? '')->exists(),
            'legal' => array_key_exists($parameters['key'] ?? '', Page::LEGAL)
                && $this->page($parameters['key'])->isPublic($locale),
            default => false,
        };
    }

    private function albums(string $locale)
    {
        return GalleryAlbum::query()->published($locale)->whereHas('photos', fn ($query) => $query->visible($locale));
    }

    private function page(string $key): Page
    {
        return $this->site->page($key);
    }

    /**
     * Même page dans chaque langue disponible, pour le choix de langue.
     *
     * @return array<string, string> Langue => adresse
     */
    public function translations(): array
    {
        $route = $this->request->route();
        $name = $this->baseName($route?->getName());

        if (! in_array($name, self::PAGES, true)) {
            return [];
        }

        $parameters = $route->parameters();
        $query = array_filter(['campus' => $this->site->campusParameter()]);
        $urls = [];

        foreach (array_keys(self::LOCALES) as $locale) {
            if ($this->isComplete($name, $parameters, $locale)) {
                $urls[$locale] = $this->route($name, [...$parameters, ...$query], $locale);
            }
        }

        return $urls;
    }

    /** Adresse de référence : seuls le campus et le numéro de page comptent. */
    public function canonical(): string
    {
        $page = (int) $this->pageNumber();
        $query = array_filter([
            'campus' => $this->site->campusParameter(),
            'page' => $page > 1 ? $page : null,
        ]);

        return $this->request->url().($query === [] ? '' : '?'.http_build_query($query));
    }

    /**
     * Versions équivalentes pour les moteurs de recherche. Une liste filtrée ou
     * une page suivante n'a pas le même contenu dans chaque langue.
     *
     * @return array<string, string>
     */
    public function alternates(): array
    {
        $urls = $this->isIndexable() && $this->pageNumber() <= 1 ? $this->translations() : [];

        return count($urls) > 1 ? $urls : [];
    }

    /** Hors production, rien n'est indexé. Les pages vides et les listes filtrées non plus. */
    public function isIndexable(): bool
    {
        $route = $this->request->route();

        return config('eis.indexable')
            && blank($this->request->query('category'))
            && $this->isComplete($this->baseName($route?->getName()) ?? '', $route?->parameters() ?? [], app()->getLocale());
    }

    private function pageNumber(): int
    {
        $page = $this->request->query('page');

        return is_string($page) && ctype_digit($page) ? (int) $page : 1;
    }
}
