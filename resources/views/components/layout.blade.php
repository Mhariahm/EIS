@inject('site', 'App\Support\Site')
@props([
    'title',
    'description',
    'loaderLogo' => 'images/logo-green.png',
    'loaderDelay' => 1500,
    'loaderFade' => 500,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <x-seo :title="$title" :description="$description">{{ $seo ?? '' }}</x-seo>

    <link rel="icon" href="{{ asset('images/logo-green.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-green.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body @if ($hero = $site->home()->imageUrl(App\Models\Page::HERO, 'large')) style="--hero-image: url('{{ $hero }}')" @endif>
    <x-loading-screen :logo="$loaderLogo" :delay="$loaderDelay" :fade="$loaderFade" />
    <x-site-header />

    {{ $slot }}

    {{ $footer }}

    {{ $dialogs ?? '' }}
</body>
</html>
