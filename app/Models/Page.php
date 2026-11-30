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

    /** Noms affichés dans l'administration. */
    public const NAMES = [
        self::HOME => 'Accueil',
        self::CALENDAR => 'Calendrier',
        self::ADMISSIONS => 'Admissions',
        'privacy' => 'Politique de confidentialité',
        'terms' => 'Conditions d\'utilisation',
        'legal-notice' => 'Mentions légales',
    ];

    /** Noms des textes, pour la liste des traductions manquantes. */
    public const FIELDS = [
        'hero_title' => 'titre',
        'hero_motto' => 'devise',
        'hero_tagline' => 'phrase d\'accroche',
        'hero_grades' => 'niveaux',
        'hero_location' => 'localisation',
        'about_title' => 'titre de la présentation',
        'about_body' => 'texte de la présentation',
        'about_highlights' => 'points forts',
        'about_image_alt' => 'description de l\'image',
        'programs_title' => 'titre des programmes',
        'programs_subtitle' => 'sous-titre des programmes',
        'news_title' => 'titre des actualités',
        'news_subtitle' => 'sous-titre des actualités',
        'contact_title' => 'titre du contact',
        'contact_subtitle' => 'sous-titre du contact',
        'map_title' => 'titre de la carte',
        'map_subtitle' => 'sous-titre de la carte',
        'cta_title' => 'titre de l\'invitation',
        'cta_text' => 'texte de l\'invitation',
        'seo_title' => 'titre pour les moteurs de recherche',
        'seo_description' => 'description pour les moteurs de recherche',
        'subtitle' => 'sous-titre',
        'description' => 'description pour les moteurs de recherche',
        'footer_title' => 'titre de l\'invitation',
        'footer_text' => 'texte de l\'invitation',
        'intro_title' => 'titre de la présentation',
        'intro_body' => 'texte de la présentation',
        'image_alt' => 'description de l\'image',
        'steps_title' => 'titre des étapes',
        'steps_subtitle' => 'sous-titre des étapes',
        'classes_title' => 'titre des classes',
        'classes_subtitle' => 'sous-titre des classes',
        'requirements_title' => 'titre des conditions',
        'requirements_subtitle' => 'sous-titre des conditions',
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

    public function text(string $field, ?string $locale = null): ?string
    {
        return $this->translations($field)[$locale ?? app()->getLocale()] ?? null;
    }

    public function safeHtml(string $field, ?string $locale = null): string
    {
        return ArticleHtml::clean($this->text($field, $locale));
    }

    public function isPublic(?string $locale = null): bool
    {
        return $this->is_published
            && filled($this->text('title', $locale))
            && filled(strip_tags($this->safeHtml('body', $locale)));
    }
}
