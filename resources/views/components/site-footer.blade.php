@inject('site', 'App\Support\Site')
@props([
    'ctaTitle' => null,
    'ctaText' => null,
    'ctaLabel' => 'Contact Us',
    'ctaIcon' => 'fa-envelope',
    'admissions' => false,
])
@php
    $isHome = request()->routeIs('home');
    $base = $isHome ? '' : route('home');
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
                <h3>{{ $ctaTitle }}</h3>
                <p>{{ $ctaText }}</p>
                <a href="{{ $ctaUrl }}" class="cta-button">
                    <i class="fas {{ $ctaIcon }}"></i>
                    {{ $ctaLabel }}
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
                    <h4>{{ $site->name() }}</h4>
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
                <h4>Quick Links</h4>
                <ul>
                    @if ($isHome)
                        <li><a href="#home"><i class="fas fa-home"></i> Home</a></li>
                        <li><a href="#programs"><i class="fas fa-graduation-cap"></i> Programs</a></li>
                        <li><a href="{{ route('gallery.index') }}"><i class="fas fa-images"></i> Gallery</a></li>
                        @if ($site->canContact() && $site->showsHomeCampus())
                            <li><a href="#contact"><i class="fas fa-envelope"></i> Contact</a></li>
                        @endif
                        @if ($campus && $site->showsHomeCampus())
                            <li><a href="#maps"><i class="fas fa-map-marker-alt"></i> Location</a></li>
                        @endif
                    @else
                        <li><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li><a href="{{ route('academic-calendar') }}"><i class="fas fa-calendar-alt"></i> Academic Calendar</a></li>
                        <li><a href="{{ route('admissions') }}"><i class="fas fa-file-alt"></i> Admissions</a></li>
                    @endif
                </ul>
            </div>

            <div class="footer-section resources">
                <h4>Resources</h4>
                <ul>
                    @if ($isHome)
                        <li><a href="{{ route('academic-calendar') }}"><i class="fas fa-calendar"></i> Academic Calendar</a></li>
                        <li><a href="{{ route('admissions') }}"><i class="fas fa-file-alt"></i> Admissions</a></li>
                    @else
                        <li><a href="{{ route('gallery.index') }}"><i class="fas fa-images"></i> Gallery</a></li>
                        @if ($site->canContact() && $site->showsHomeCampus())
                            <li><a href="{{ $base }}#contact"><i class="fas fa-envelope"></i> Contact</a></li>
                        @endif
                        @if ($campus && $site->showsHomeCampus())
                            <li><a href="{{ $base }}#maps"><i class="fas fa-map-marker-alt"></i> Location</a></li>
                        @endif
                    @endif
                </ul>
            </div>

            <div class="footer-section social">
                @if ($socials)
                    <h4>Follow Us</h4>
                    <div class="social-links">
                        @foreach ($socials as $key => $social)
                            <a href="{{ $social['url'] }}" class="social-link {{ $key === 'x' ? 'twitter' : $key }}" target="_blank" rel="noopener noreferrer" aria-label="Follow us on {{ $social['label'] }}">
                                <i class="fab {{ $social['icon'] }}"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
                <div class="newsletter">
                    <h5>Stay Updated</h5>
                    <form class="newsletter-form">
                        <input type="email" placeholder="Enter your email">
                        <button type="submit" aria-label="Subscribe to newsletter">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="footer-bottom-content">
            <div class="copyright">
                <p>&copy; {{ date('Y') }} {{ $site->translated('copyright') ?? $site->name().'. All Rights Reserved.' }}</p>
                @if ($legalPages)
                    <div class="legal-links">
                        @foreach ($legalPages as $key => $label)
                            <a href="{{ route('legal', $key) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            @unless ($isHome)
                <div class="developer-credit">
                    <p>Website by <strong>Mister Akanji</strong></p>
                </div>
            @endunless
        </div>
    </div>
</footer>
