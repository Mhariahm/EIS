@inject('site', 'App\Support\Site')
@inject('localization', 'App\Support\Localization')
@props([
    'ctaTitle' => null,
    'ctaText' => null,
    'ctaLabel' => null,
    'ctaIcon' => 'fa-envelope',
    'admissions' => false,
])
@php
    $isHome = $localization->isCurrent('home');
    $base = $isHome ? '' : lroute('home');
    $campus = $site->campus();
    $email = $admissions ? ($campus?->admissions_email ?: $campus?->email) : $campus?->email;
    // Le formulaire de l'accueil écrit au campus principal : pour un autre campus, on utilise son e-mail.
    $ctaUrl = match (true) {
        ! $site->showsHomeCampus() => filled($email) ? 'mailto:'.$email : null,
        $site->canContact() => $base.'#contact',
        default => null,
    };
    $legalPages = $site->legalPages();
    $socials = $site->socials();
@endphp
<footer class="main-footer">
    @if (filled($ctaTitle) && $ctaUrl)
        <div class="footer-cta">
            <div class="cta-content">
                <h2>{{ $ctaTitle }}</h2>
                <p>{{ $ctaText }}</p>
                <a href="{{ $ctaUrl }}" class="cta-button">
                    <i class="fas {{ $ctaIcon }}"></i>
                    {{ $ctaLabel ?? __('Contact Us') }}
                </a>
            </div>
        </div>
    @endif

    <div class="footer-content">
        <div class="footer-container">
            <div class="footer-section school-info">
                <div class="school-logo">
                    <img src="{{ $site->logo() }}" alt="{{ $site->name() }}">
                </div>
                <div class="school-details">
                    <h2>{{ $site->name() }}</h2>
                    @if ($isHome && $site->translated('footer_description'))
                        <p class="school-description">{{ $site->translated('footer_description') }}</p>
                    @endif
                    @if ($campus)
                        <p class="address">
                            <i class="fas fa-map-marker-alt"></i>
                            {{ $campus->address }}
                        </p>
                    @endif
                    @if ($campus?->phones)
                        <p class="phone">
                            <i class="fas fa-phone"></i>
                            {{ $campus->phones[0] }}
                        </p>
                    @endif
                    @if (filled($email))
                        <p class="email">
                            <i class="fas fa-envelope"></i>
                            {{ $email }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="footer-section quick-links">
                <h2>{{ __('Quick Links') }}</h2>
                <ul>
                    @if ($isHome)
                        <li><a href="#home"><i class="fas fa-home"></i> {{ __('Home') }}</a></li>
                        <li><a href="#programs"><i class="fas fa-graduation-cap"></i> {{ __('Programs') }}</a></li>
                        @if ($localization->isAccessible('gallery.index'))
                            <li><a href="{{ lroute('gallery.index') }}"><i class="fas fa-images"></i> {{ __('Gallery') }}</a></li>
                        @endif
                        @if ($site->canContact() && $site->showsHomeCampus())
                            <li><a href="#contact"><i class="fas fa-envelope"></i> {{ __('Contact') }}</a></li>
                        @endif
                        @if ($campus && $site->showsHomeCampus())
                            <li><a href="#maps"><i class="fas fa-map-marker-alt"></i> {{ __('Location') }}</a></li>
                        @endif
                    @else
                        <li><a href="{{ lroute('home') }}"><i class="fas fa-home"></i> {{ __('Home') }}</a></li>
                        @if ($localization->isAccessible('academic-calendar'))
                            <li><a href="{{ lroute('academic-calendar') }}"><i class="fas fa-calendar-alt"></i> {{ __('Academic Calendar') }}</a></li>
                        @endif
                        @if ($localization->isAccessible('admissions'))
                            <li><a href="{{ lroute('admissions') }}"><i class="fas fa-file-alt"></i> {{ __('Admissions') }}</a></li>
                        @endif
                    @endif
                </ul>
            </div>

            <div class="footer-section resources">
                <h2>{{ __('Resources') }}</h2>
                <ul>
                    @if ($isHome)
                        @if ($localization->isAccessible('academic-calendar'))
                            <li><a href="{{ lroute('academic-calendar') }}"><i class="fas fa-calendar"></i> {{ __('Academic Calendar') }}</a></li>
                        @endif
                        @if ($localization->isAccessible('admissions'))
                            <li><a href="{{ lroute('admissions') }}"><i class="fas fa-file-alt"></i> {{ __('Admissions') }}</a></li>
                        @endif
                    @else
                        @if ($localization->isAccessible('gallery.index'))
                            <li><a href="{{ lroute('gallery.index') }}"><i class="fas fa-images"></i> {{ __('Gallery') }}</a></li>
                        @endif
                        @if ($site->canContact() && $site->showsHomeCampus())
                            <li><a href="{{ $base }}#contact"><i class="fas fa-envelope"></i> {{ __('Contact') }}</a></li>
                        @endif
                        @if ($campus && $site->showsHomeCampus())
                            <li><a href="{{ $base }}#maps"><i class="fas fa-map-marker-alt"></i> {{ __('Location') }}</a></li>
                        @endif
                    @endif
                </ul>
            </div>

            <div class="footer-section social">
                @if ($socials)
                    <h2>{{ __('Follow Us') }}</h2>
                    <div class="social-links">
                        @foreach ($socials as $key => $social)
                            <a href="{{ $social['url'] }}" class="social-link {{ $key === 'x' ? 'twitter' : $key }}" target="_blank" rel="noopener noreferrer" aria-label="{{ __('Follow us on :network', ['network' => $social['label']]) }}">
                                <i class="fab {{ $social['icon'] }}"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
                <x-newsletter-form />
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="footer-bottom-content">
            <div class="copyright">
                <p>&copy; {{ date('Y') }} {{ $site->translated('copyright') ?? __(':school. All Rights Reserved.', ['school' => $site->name()]) }}</p>
                @if ($legalPages)
                    <div class="legal-links">
                        @foreach ($legalPages as $key => $label)
                            <a href="{{ lroute('legal', $key) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            @unless ($isHome)
                <div class="developer-credit">
                    <p>{{ __('Website by') }} <strong>Mister Akanji</strong></p>
                </div>
            @endunless
        </div>
    </div>
</footer>
