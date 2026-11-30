@props([
    'ctaTitle',
    'ctaText',
    'ctaLabel',
    'ctaIcon' => 'fa-envelope',
    'email' => 'info@excellenceinternationalschools.com',
    'formsLabel' => 'Download Forms',
])
@php
    $isHome = request()->routeIs('home');
    $base = $isHome ? '' : route('home');
@endphp
<footer class="main-footer">
    <div class="footer-cta">
        <div class="cta-content">
            <h3>{{ $ctaTitle }}</h3>
            <p>{{ $ctaText }}</p>
            <a href="{{ $base }}#contact" class="cta-button">
                <i class="fas {{ $ctaIcon }}"></i>
                {{ $ctaLabel }}
            </a>
        </div>
    </div>

    <div class="footer-content">
        <div class="footer-container">
            <div class="footer-section school-info">
                <div class="school-logo">
                    <img src="{{ asset('images/logo-green.png') }}" alt="EIS Logo">
                </div>
                <div class="school-details">
                    <h4>Excellence International Schools</h4>
                    @if ($isHome)
                        <p class="school-description">
                            Premier Islamic international school in Abidjan offering bilingual and trilingual education in English, French, and Arabic from Pre-K through 8th Grade.
                        </p>
                    @endif
                    <p class="address">
                        <i class="fas fa-map-marker-alt"></i>
                        01 BP Abidjan, Côte d'Ivoire, Abobo
                    </p>
                    <p class="phone">
                        <i class="fas fa-phone"></i>
                        (225) 050 594 4492
                    </p>
                    <p class="email">
                        <i class="fas fa-envelope"></i>
                        {{ $email }}
                    </p>
                </div>
            </div>

            <div class="footer-section quick-links">
                <h4>Quick Links</h4>
                <ul>
                    @if ($isHome)
                        <li><a href="#home"><i class="fas fa-home"></i> Home</a></li>
                        <li><a href="#programs"><i class="fas fa-graduation-cap"></i> Programs</a></li>
                        <li><a href="#gallery"><i class="fas fa-images"></i> Gallery</a></li>
                        <li><a href="#contact"><i class="fas fa-envelope"></i> Contact</a></li>
                        <li><a href="#maps"><i class="fas fa-map-marker-alt"></i> Location</a></li>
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
                        <li><a href="{{ $base }}#gallery"><i class="fas fa-images"></i> Gallery</a></li>
                        <li><a href="{{ $base }}#contact"><i class="fas fa-envelope"></i> Contact</a></li>
                        <li><a href="{{ $base }}#maps"><i class="fas fa-map-marker-alt"></i> Location</a></li>
                        <li><a href="#"><i class="fas fa-download"></i> {{ $formsLabel }}</a></li>
                    @endif
                </ul>
            </div>

            <div class="footer-section social">
                <h4>Follow Us</h4>
                <div class="social-links">
                    <a href="#" class="social-link facebook" aria-label="Follow us on Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="social-link twitter" aria-label="Follow us on Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="social-link instagram" aria-label="Follow us on Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="social-link linkedin" aria-label="Connect with us on LinkedIn">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                </div>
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
                <p>&copy; 2024 Excellence International Schools. All Rights Reserved.</p>
                <div class="legal-links">
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                    <a href="#">Legal Notice</a>
                </div>
            </div>
            @unless ($isHome)
                <div class="developer-credit">
                    <p>Website by <strong>Mister Akanji</strong></p>
                </div>
            @endunless
        </div>
    </div>
</footer>
