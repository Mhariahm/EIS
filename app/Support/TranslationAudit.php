<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\AdmissionItem;
use App\Models\Campus;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\GradeLevel;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Setting;
use App\Models\Stat;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Compare les textes anglais visibles avec leur traduction.
 *
 * L'accueil et les textes communs (menus, pied de page) conditionnent toutes
 * les pages traduites. Chaque article, album ou page légale est vérifié à part.
 */
class TranslationAudit
{
    private const SOURCE = Localization::DEFAULT;

    /** @var array<string, array<int, array{label: string, record: Model}>> */
    private array $results = [];

    public function isComplete(string $page, string $locale): bool
    {
        return $this->missing('home', $locale) === []
            && (! in_array($page, ['academic-calendar', 'admissions'], true) || $this->missing($page, $locale) === []);
    }

    /**
     * Textes à traduire pour ouvrir une page.
     *
     * @return array<int, array{label: string, record: Model}>
     */
    public function missing(string $page, string $locale): array
    {
        return $this->results["{$page}|{$locale}"] ??= match ($page) {
            'home' => $this->home($locale),
            'academic-calendar' => $this->calendar($locale),
            'admissions' => $this->admissions($locale),
            'news' => $this->news($locale),
            'gallery' => $this->gallery($locale),
            default => [],
        };
    }

    private function home(string $locale): array
    {
        $missing = [];

        foreach (Setting::where('key', Setting::GENERAL)->get() as $setting) {
            foreach (['footer_description' => 'présentation du pied de page', 'copyright' => 'mention de droits'] as $field => $label) {
                if ($this->isMissing(data_get($setting->value, $field.'.'.self::SOURCE), data_get($setting->value, "{$field}.{$locale}"))) {
                    $missing[] = ['label' => "Réglages : {$label}", 'record' => $setting];
                }
            }
        }

        $home = Page::where('key', Page::HOME)->first();

        // Le titre est toujours exigé : une langue ne s'ouvre jamais par accident.
        if ($home === null || blank($home->text('hero_title', $locale))) {
            $missing[] = ['label' => 'Accueil : titre', 'record' => $home ?? new Page(['key' => Page::HOME])];
        }

        return [
            ...$missing,
            ...$this->page(Page::HOME, $locale, ['hero_title']),
            ...$this->records('Campus', Campus::query()->published(self::SOURCE)->get(), $locale, 'name', ['name' => 'nom', 'address' => 'adresse', 'hours' => 'horaires']),
            ...$this->records('Programme', Program::query()->published(self::SOURCE)->get(), $locale, 'title', ['title' => 'titre', 'excerpt' => 'résumé', 'description' => 'description', 'features' => 'points forts', 'image_alt' => 'description de l\'image']),
            ...$this->records('Chiffre clé', Stat::query()->published(self::SOURCE)->get(), $locale, 'label', ['label' => 'libellé']),
            ...$this->records('Témoignage', Testimonial::query()->published(self::SOURCE)->get(), $locale, 'author_name', ['quote' => 'texte', 'author_role' => 'fonction']),
        ];
    }

    private function calendar(string $locale): array
    {
        $missing = $this->page(Page::CALENDAR, $locale);

        foreach (AcademicYear::query()->visible(self::SOURCE)->with(['terms', 'events'])->get() as $year) {
            // Le lien mène à l'année, où se modifient les trimestres et les dates.
            foreach ([
                ...$this->records("{$year->label}, trimestre", $year->terms, $locale, 'name', ['name' => 'nom']),
                ...$this->records("{$year->label}, date", $year->events, $locale, 'title', ['title' => 'titre', 'description' => 'description']),
            ] as $item) {
                $missing[] = [...$item, 'record' => $year];
            }
        }

        return $missing;
    }

    private function admissions(string $locale): array
    {
        return [
            ...$this->page(Page::ADMISSIONS, $locale),
            ...$this->records('Classe', GradeLevel::query()->published(self::SOURCE)->get(), $locale, 'name', ['name' => 'nom', 'subtitle' => 'sous-titre', 'description' => 'description']),
            ...$this->records('Admission', AdmissionItem::query()->published(self::SOURCE)->get(), $locale, 'title', ['title' => 'titre', 'description' => 'description', 'items' => 'points']),
        ];
    }

    private function news(string $locale): array
    {
        $translated = Post::query()->published($locale)->pluck('id');

        return Post::query()->published(self::SOURCE)->whereKeyNot($translated)->get()
            ->map(fn (Post $post): array => ['label' => 'Article « '.$this->name($post, 'title').' »', 'record' => $post])
            ->all();
    }

    private function gallery(string $locale): array
    {
        $albums = GalleryAlbum::query()->published(self::SOURCE)->whereHas('photos', fn ($query) => $query->visible(self::SOURCE))->get();
        $missing = $this->records('Album', $albums, $locale, 'title', ['title' => 'titre']);

        foreach ($albums as $album) {
            $photos = $album->photos()->visible(self::SOURCE)->get();
            $count = $photos->filter(fn (GalleryPhoto $photo): bool => $this->fieldIsMissing($photo, 'alt', $locale)
                || $this->fieldIsMissing($photo, 'caption', $locale))->count();

            if ($count > 0) {
                $missing[] = ['label' => 'Album « '.$this->name($album, 'title')." » : {$count} ".Str::plural('photo', $count).' à traduire', 'record' => $album];
            }
        }

        return $missing;
    }

    /**
     * @param  array<int, string>  $except
     * @return array<int, array{label: string, record: Model}>
     */
    private function page(string $key, string $locale, array $except = []): array
    {
        $page = Page::where('key', $key)->first();
        $missing = [];

        foreach ($page?->content[self::SOURCE] ?? [] as $field => $text) {
            if (! in_array($field, $except, true) && $this->isMissing($text, $page->content[$locale][$field] ?? null)) {
                $missing[] = ['label' => Page::NAMES[$key].' : '.(Page::FIELDS[$field] ?? $field), 'record' => $page];
            }
        }

        return $missing;
    }

    /**
     * @param  iterable<int, Model>  $records
     * @param  array<string, string>  $fields
     * @return array<int, array{label: string, record: Model}>
     */
    private function records(string $type, iterable $records, string $locale, string $name, array $fields): array
    {
        $missing = [];

        foreach ($records as $record) {
            foreach ($fields as $field => $label) {
                if ($this->fieldIsMissing($record, $field, $locale)) {
                    $missing[] = ['label' => "{$type} « ".$this->name($record, $name)." » : {$label}", 'record' => $record];
                }
            }
        }

        return $missing;
    }

    private function fieldIsMissing(Model $record, string $field, string $locale): bool
    {
        return $this->isMissing(
            $record->getTranslation($field, self::SOURCE, false),
            $record->getTranslation($field, $locale, false),
        );
    }

    private function name(Model $record, string $field): string
    {
        $name = $record->isTranslatableAttribute($field) ? $record->getTranslation($field, self::SOURCE, false) : $record->getAttribute($field);

        return Str::limit((string) $name, 50);
    }

    /** Une liste est complète si chaque élément anglais a son équivalent. */
    private function isMissing(mixed $source, mixed $translation): bool
    {
        if (is_array($source)) {
            $source = array_filter($source, $this->hasText(...));
            $translation = is_array($translation) ? array_filter($translation, $this->hasText(...)) : [];

            return count($translation) < count($source);
        }

        return $this->hasText($source) && ! $this->hasText($translation);
    }

    private function hasText(mixed $value): bool
    {
        return is_string($value) && trim(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($value)))) !== '';
    }
}
