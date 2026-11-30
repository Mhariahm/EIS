@inject('site', 'App\Support\Site')
@props([
    'title',
    'description',
    'image' => null,
    'type' => 'website',
    'noindex' => false,
    'structuredData' => null,
    'loaderLogo' => 'images/logo-green.png',
    'loaderDelay' => 1500,
    'loaderFade' => 500,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <x-seo :title="$title" :description="$description" :image="$image" :type="$type" :noindex="$noindex" />
    @if ($structuredData && ! $noindex)
        {{-- JSON_HEX_* empêche un texte saisi de fermer la balise script. --}}
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) !!}</script>
    @endif

    <link rel="icon" href="{{ asset('images/logo-green.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-green.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    {{-- Sans JavaScript, l'écran de chargement et les animations cacheraient la page. --}}
    <noscript>
        <style>
            .loading-screen { display: none !important; }
            .program-card, .news-card, .testimonial-container { opacity: 1 !important; transform: none !important; }
            .calendar-content { display: block !important; }
            .calendar-navigation, .hamburger { display: none !important; }
            .nav-menu { position: static !important; flex-flow: row wrap !important; gap: 0.5rem !important; height: auto !important; padding: 0 !important; visibility: visible !important; }
            @media (max-width: 1024px) {
                /* L'en-tête, plus haut, ne doit pas recouvrir le titre. */
                .main-header { position: static !important; }
                .navbar { flex-wrap: wrap; justify-content: center !important; }
            }
        </style>
    </noscript>
</head>
{{-- Adresse du site, même quand le CSS vient du serveur de développement de Vite. --}}
<body style="--hero-image: url('{{ $site->home()->imageUrl(App\Models\Page::HERO, 'large') ?? asset('images/students-college.jpg') }}')">
    <a href="#main" class="skip-link">{{ __('Skip to content') }}</a>
    <x-loading-screen :logo="$loaderLogo" :delay="$loaderDelay" :fade="$loaderFade" />
    <x-site-header />

    <main id="main" tabindex="-1">
        {{ $slot }}
    </main>

    {{ $footer }}

    {{ $dialogs ?? '' }}
</body>
</html>
