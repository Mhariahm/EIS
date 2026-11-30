@inject('site', 'App\Support\Site')
@php
    $isHome = request()->routeIs('home');
    // Sur l'accueil, des ancres simples conservent le défilement fluide.
    $base = $isHome ? '' : route('home');
@endphp
<header class="main-header">
    <nav class="navbar">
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

        <ul class="nav-menu">
            <li class="nav-item">
                <a href="{{ $isHome ? '#home' : route('home') }}" @class(['nav-link', 'active' => $isHome]) data-translate="nav.home">Home</a>
            </li>
            <li class="nav-item">
                <a href="{{ $base }}#programs" class="nav-link" data-translate="nav.programs">Programs</a>
            </li>
            <li class="nav-item">
                <a href="{{ route('gallery.index') }}" class="nav-link" data-translate="nav.gallery">Gallery</a>
            </li>
            @if ($site->canContact() && $site->showsHomeCampus())
            <li class="nav-item">
                <a href="{{ $base }}#contact" class="nav-link" data-translate="nav.contact">Contact</a>
            </li>
            @endif
            @if ($site->campus() && $site->showsHomeCampus())
            <li class="nav-item">
                <a href="{{ $base }}#maps" class="nav-link" data-translate="nav.location">Location</a>
            </li>
            @endif
            {{-- Seul l'accueil est traduit : le sélecteur sera commun à toutes les pages au lot 6. --}}
            @if ($isHome)
                <li class="nav-item mobile-lang-switcher">
                    <div class="language-switcher mobile">
                        <button class="lang-btn active" data-lang="en" title="English">
                            <i class="fas fa-globe"></i>
                            <span>EN</span>
                        </button>
                        <button class="lang-btn" data-lang="fr" title="Français">
                            <i class="fas fa-globe"></i>
                            <span>FR</span>
                        </button>
                    </div>
                </li>
            @endif
        </ul>

        <div class="hamburger">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </div>
    </nav>
</header>
