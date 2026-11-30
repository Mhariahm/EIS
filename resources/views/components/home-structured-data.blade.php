@props(['site', 'description', 'programs'])
@php
    $campus = $site->campus();
    $data = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => $site->name(),
        'url' => route('home'),
        'logo' => url($site->logo('images/logo.png')),
        'description' => $description,
        'telephone' => $campus?->phones[0] ?? null,
        'email' => $campus?->email,
        'address' => $campus ? [
            '@type' => 'PostalAddress',
            'streetAddress' => $campus->address,
            'addressCountry' => $campus->country,
        ] : null,
        'geo' => $campus?->latitude !== null && $campus?->longitude !== null ? [
            '@type' => 'GeoCoordinates',
            'latitude' => $campus->latitude,
            'longitude' => $campus->longitude,
        ] : null,
        'hasOfferCatalog' => $programs->isNotEmpty() ? [
            '@type' => 'OfferCatalog',
            'name' => 'Educational Programs',
            'itemListElement' => $programs->map(fn ($program) => [
                '@type' => 'Offer',
                'itemOffered' => [
                    '@type' => 'Course',
                    'name' => $program->title,
                    'description' => $program->excerpt,
                ],
            ])->all(),
        ] : null,
        'sameAs' => array_column($site->socials(), 'url') ?: null,
    ]);
@endphp
{{-- JSON_HEX_* empêche un texte saisi de fermer la balise script. --}}
<script type="application/ld+json">{!! json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) !!}</script>
