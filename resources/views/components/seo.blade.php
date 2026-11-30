@inject('site', 'App\Support\Site')
@inject('localization', 'App\Support\Localization')
@props(['title', 'description', 'image' => null, 'type' => 'website', 'noindex' => false])
@php
    $canonical = $localization->canonical();
    $isIndexable = ! $noindex && $localization->isIndexable();
    $alternates = $isIndexable ? $localization->alternates() : [];
    $locale = app()->getLocale();
@endphp
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $isIndexable ? 'index, follow' : ($noindex ? 'noindex, nofollow' : 'noindex, follow') }}">
@unless ($noindex)
    <link rel="canonical" href="{{ $canonical }}">
    @foreach ($alternates as $language => $url)
        <link rel="alternate" hreflang="{{ $language }}" href="{{ $url }}">
    @endforeach
    @if ($alternates)
        <link rel="alternate" hreflang="x-default" href="{{ $alternates[App\Support\Localization::DEFAULT] }}">
    @endif

    <meta property="og:type" content="{{ $type }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ url($image ?? $site->logo('images/logo.png')) }}">
    <meta property="og:site_name" content="{{ $site->name() }}">
    <meta property="og:locale" content="{{ App\Support\Localization::LOCALES[$locale][1] }}">
    @foreach (array_diff_key($alternates, [$locale => true]) as $language => $url)
        <meta property="og:locale:alternate" content="{{ App\Support\Localization::LOCALES[$language][1] }}">
    @endforeach
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
@endunless
