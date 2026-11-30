<?php

namespace App\Support;

use App\Enums\PostType;
use App\Models\Post;
use App\Models\Program;
use Illuminate\Support\Collection;

/**
 * Données destinées aux moteurs de recherche. Elles ne contiennent que des
 * informations publiées sur la page, jamais d'avis ni de chiffres non vérifiés.
 */
class StructuredData
{
    /**
     * @param  Collection<int, Program>  $programs
     * @return array<string, mixed>
     */
    public static function school(Site $site, Collection $programs): array
    {
        $campus = $site->campus();

        return self::filter([
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => $site->name(),
            'url' => lroute('home'),
            'logo' => url($site->logo('images/logo.png')),
            'description' => $site->translated('footer_description'),
            'telephone' => $campus?->phones[0] ?? null,
            'email' => $campus?->email,
            'address' => $campus ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $campus->address,
                'addressCountry' => $campus->country,
            ] : null,
            'geo' => $campus !== null && $campus->latitude !== null && $campus->longitude !== null ? [
                '@type' => 'GeoCoordinates',
                'latitude' => $campus->latitude,
                'longitude' => $campus->longitude,
            ] : null,
            'hasOfferCatalog' => $programs->isNotEmpty() ? [
                '@type' => 'OfferCatalog',
                'name' => __('Educational Programs'),
                'itemListElement' => $programs->map(fn (Program $program): array => [
                    '@type' => 'Offer',
                    'itemOffered' => [
                        '@type' => 'Course',
                        'name' => $program->title,
                        'description' => $program->excerpt,
                        'provider' => ['@type' => 'EducationalOrganization', 'name' => $site->name()],
                    ],
                ])->values()->all(),
            ] : null,
            'sameAs' => array_column($site->socials(), 'url') ?: null,
        ]);
    }

    /** @return ?array<string, mixed> */
    public static function post(Post $post, Site $site): ?array
    {
        $school = ['@type' => 'EducationalOrganization', 'name' => $site->name(), 'url' => lroute('home')];
        $image = $post->coverUrl('large');
        $common = [
            '@context' => 'https://schema.org',
            'description' => $post->excerpt,
            'image' => $image ? [url($image)] : null,
            'inLanguage' => app()->getLocale(),
        ];

        return match (true) {
            $post->type === PostType::News => self::filter([
                ...$common,
                '@type' => 'NewsArticle',
                'headline' => $post->title,
                'datePublished' => $post->published_at?->toAtomString(),
                'mainEntityOfPage' => lroute('news.show', $post->slug),
                'author' => $school,
                'publisher' => $school,
            ]),
            // Un événement doit avoir un lieu et une date, tous deux affichés sur la page.
            $post->type === PostType::Event && filled($post->event_location) && $post->event_starts_at !== null => self::filter([
                ...$common,
                '@type' => 'Event',
                'name' => $post->title,
                // La page affiche les jours, pas les heures.
                'startDate' => $post->event_starts_at->toDateString(),
                'endDate' => $post->event_ends_at?->toDateString(),
                'location' => ['@type' => 'Place', 'name' => $post->event_location, 'address' => $post->event_location],
                'organizer' => $school,
                'url' => lroute('news.show', $post->slug),
            ]),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function filter(array $data): array
    {
        return array_filter($data, fn (mixed $value): bool => filled($value));
    }
}
