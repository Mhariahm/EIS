@inject('site', 'App\Support\Site')
@inject('localization', 'App\Support\Localization')
@php
    $languages = $localization->translations();
    $isHome = $localization->isCurrent('home');
    // Sur l'accueil, des ancres simples conservent le défilement fluide.
    $base = $isHome ? '' : lroute('home');
@endphp
<header class="main-header">
    <nav class="navbar" aria-label="{{ __('Main menu') }}">
        <div class="nav-brand">
            <img src="{{ $site->logo() }}" alt="{{ $site->name() }}" class="header-logo">
            <span class="brand-text">{{ $site->name() }}</span>
        </div>

        @if ($site->campus()?->phones)
            <div class="nav-contact">
                <div class="contact-info">
                    <i class="fas fa-phone"></i>
                    <span>{{ $site->campus()->phones[0] }}</span>
                </div>
            </div>
        @endif

        {{-- Avant les liens : le clavier entre ainsi directement dans le menu ouvert. --}}
        <button type="button" class="hamburger" aria-controls="main-menu" aria-expanded="false" aria-label="{{ __('Menu') }}">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </button>

        <ul class="nav-menu" id="main-menu">
            <li class="nav-item">
                <a href="{{ $isHome ? '#home' : lroute('home') }}" @class(['nav-link', 'active' => $isHome])>{{ __('Home') }}</a>
            </li>
            <li class="nav-item">
                <a href="{{ $base }}#programs" class="nav-link">{{ __('Programs') }}</a>
            </li>
            @if ($localization->isAccessible('gallery.index'))
            <li class="nav-item">
                <a href="{{ lroute('gallery.index') }}" class="nav-link">{{ __('Gallery') }}</a>
            </li>
            @endif
            @if ($site->canContact() && $site->showsHomeCampus())
            <li class="nav-item">
                <a href="{{ $base }}#contact" class="nav-link">{{ __('Contact') }}</a>
            </li>
            @endif
            @if ($site->campus() && $site->showsHomeCampus())
            <li class="nav-item">
                <a href="{{ $base }}#maps" class="nav-link">{{ __('Location') }}</a>
            </li>
            @endif
            @if (count($languages) > 1)
                <li class="nav-item mobile-lang-switcher">
                    <div class="language-switcher mobile" role="group" aria-label="{{ __('Language') }}">
                        @foreach ($languages as $locale => $url)
                            <a href="{{ $url }}" lang="{{ $locale }}" hreflang="{{ $locale }}" title="{{ App\Support\Localization::LOCALES[$locale][0] }}" @class(['lang-btn', 'active' => $locale === app()->getLocale()]) @if ($locale === app()->getLocale()) aria-current="true" @endif>
                                <i class="fas fa-globe" aria-hidden="true"></i>
                                <span>{{ strtoupper($locale) }}</span>
                            </a>
                        @endforeach
                    </div>
                </li>
            @endif
        </ul>
    </nav>
</header>
