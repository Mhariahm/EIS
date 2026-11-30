@php
    $campus = $site->campus();
    $seoTitle = $page->text('seo_title') ?? $site->name();
    $seoDescription = $page->text('seo_description') ?? $site->translated('footer_description') ?? $site->name();
    $hasWhatsApp = filled($campus?->whatsapp);
    $hasEmail = filled($campus?->email);
    $highlights = data_get($page->content, app()->getLocale().'.about_highlights');
    $highlights = is_array($highlights) ? array_values(array_filter($highlights, 'is_string')) : [];
    $hasAbout = filled($page->text('about_title')) || filled($page->text('about_body'));
@endphp
<x-layout
    :title="$seoTitle"
    :description="$seoDescription"
    loaderLogo="images/logo.png"
    :loaderDelay="300"
    :loaderFade="300"
>
    <x-slot:seo>
        <meta name="author" content="{{ $site->name() }}">
        <meta name="robots" content="index, follow">

        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ route('home') }}">
        <meta property="og:title" content="{{ $seoTitle }}">
        <meta property="og:description" content="{{ $seoDescription }}">
        <meta property="og:image" content="{{ url($site->logo('images/logo.png')) }}">
        <meta property="og:site_name" content="{{ $site->name() }}">
        <meta property="og:locale" content="en_US">

        <meta name="twitter:card" content="summary">

        <x-home-structured-data :site="$site" :description="$seoDescription" :programs="$programs" />
    </x-slot:seo>

            <section class="hero" id="home">
                <div class="hero-overlay"></div>
                <div class="hero-content">
                    <div class="hero-text">
                        <h1 class="hero-title">
                            @foreach (preg_split('/\R/', $page->text('hero_title') ?? $site->name()) as $line)
                                <span class="title-line">{{ $line }}</span>
                            @endforeach
                        </h1>
                        <div class="hero-subtitle">
                            <span class="language-badge" data-translate="hero.languages.english">English</span>
                            <span class="language-badge" data-translate="hero.languages.french">Français</span>
                            <span class="language-badge" data-translate="hero.languages.arabic">العربية</span>
                </div>
                        <p class="hero-description">
                            @if ($page->text('hero_motto')) <x-text tag="strong" :values="$page->translations('hero_motto')" /><br> @endif
                            @if ($page->text('hero_tagline')) <x-text tag="span" :values="$page->translations('hero_tagline')" /><br> @endif
                            @if ($page->text('hero_grades')) <x-text tag="em" :values="$page->translations('hero_grades')" /><br> @endif
                            <x-text tag="span" :values="$page->translations('hero_location')" class="hero-location" />
                        </p>
                    </div>

                    <div class="hero-actions">
                        <div class="cta-buttons">
                            @if ($hasWhatsApp || $hasEmail)
                            <a href="#contact" class="cta-btn primary">
                                <i class="fas fa-graduation-cap"></i>
                                <span data-translate="hero.cta.apply">Apply Now</span>
                            </a>
                            @endif
                            @if ($campus)
                            <a href="#maps" class="cta-btn secondary">
                                <i class="fas fa-map-marker-alt"></i>
                                <span data-translate="hero.cta.visit">Schedule Visit</span>
                            </a>
                            @endif
                            @if ($hasWhatsApp || $hasEmail)
                            <a href="#contact" class="cta-btn outline">
                                <i class="fas fa-envelope"></i>
                                <span data-translate="hero.cta.contact">Contact Us</span>
                            </a>
                            @endif
                    </div>
                    </div>
                </div>

                <div class="scroll-indicator">
                    <div class="scroll-arrow">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <span data-translate="hero.scroll">Discover More</span>
                </div>
            </section>

            @if ($programs->isEmpty())
                <div id="programs"></div>
            @else
                <section class="programs-section" id="programs">
                    <div class="section-header">
                        <x-text tag="h2" :values="$page->translations('programs_title')" class="section-title" />
                        <x-text tag="p" :values="$page->translations('programs_subtitle')" class="section-subtitle" />
                    </div>

                    <div class="programs-grid">
                        @foreach ($programs as $program)
                            <x-program-card :program="$program" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($hasAbout)
                <section class="about-section">
                    <div class="about-container">
                        @if ($page->imageUrl(App\Models\Page::ABOUT, 'large'))
                            <div class="about-image">
                                <div class="image-wrapper">
                                    <img src="{{ $page->imageUrl(App\Models\Page::ABOUT, 'large') }}" alt="{{ $page->text('about_image_alt') }}">
                                    @if ($stats->isNotEmpty())
                                        <div class="image-overlay">
                                            <div class="stats-grid">
                                                @foreach ($stats as $stat)
                                                    <div class="stat-item">
                                                        <div class="stat-number">{{ $stat->value }}</div>
                                                        <x-text tag="div" :values="$stat->getTranslations('label')" class="stat-label" />
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="about-content">
                            <div class="content-header">
                                <x-text tag="h2" :values="$page->translations('about_title')" class="about-title" />
                                <div class="title-decoration"></div>
                            </div>

                            <div class="about-text">
                                <div class="about-body">{!! $page->safeHtml('about_body') !!}</div>

                                @if ($highlights)
                                    <div class="mission-highlights">
                                        @foreach ($highlights as $highlight)
                                            <div class="highlight-item">
                                                <i class="fas {{ ['fa-heart', 'fa-users', 'fa-star'][$loop->index % 3] }}"></i>
                                                <span>{{ $highlight }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($hasWhatsApp || $hasEmail)
                                    <a href="#contact" class="about-cta">
                                        Learn More About EIS
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            @endif
            @foreach ($testimonials as $testimonial)
                <section class="testimonial-section">
                    <div class="testimonial-container">
                        <div class="testimonial-content">
                            <div class="quote-mark left">
                                <i class="fas fa-quote-left"></i>
                            </div>

                            <x-text tag="blockquote" :values="$testimonial->getTranslations('quote')" class="testimonial-text" />

                            <div class="quote-mark right">
                                <i class="fas fa-quote-right"></i>
                            </div>

                            <div class="testimonial-author">
                                <div class="author-info">
                                    <h4 class="author-name">{{ $testimonial->author_name }}</h4>
                                    <x-text tag="p" :values="$testimonial->getTranslations('author_role')" class="author-title" />
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @endforeach

            @if ($posts->isNotEmpty())
                <section class="news-events-section" id="news">
                    <div class="section-header">
                        <x-text tag="h2" :values="$page->translations('news_title')" class="section-title" />
                        <x-text tag="p" :values="$page->translations('news_subtitle')" class="section-subtitle" />
                    </div>

                    <div class="news-container">
                        <div class="news-header">
                            <div class="news-title">
                                <h3>Latest Updates</h3>
                                <a href="{{ route('news.index') }}" class="view-all-link">
                                    View All Events
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>

                        <div class="news-grid">
                            @foreach ($posts as $post)
                                <x-news-card :post="$post" />
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            @if ($campus)
            <section class="contact-location-section">
                <div class="contact-location-container">
                    @if ($hasWhatsApp || $hasEmail)
                    <div class="contact-form-container" id="contact">
                        <div class="form-header">
                            <x-text tag="h2" :values="$page->translations('contact_title')" class="form-title" />
                            <x-text tag="p" :values="$page->translations('contact_subtitle')" class="form-subtitle" />
                        </div>

                        <form class="contact-form" id="contact-form" data-school="{{ $site->name() }}" data-whatsapp="{{ $campus->whatsapp }}" data-email="{{ $campus->email }}">
                            <div class="form-group communication-method">
                                <label class="method-label">
                                    <i class="fas fa-paper-plane"></i>
                                    <span data-translate="contact.method.question">How would you like to send your message?</span>
                                </label>
                                <div class="method-options">
                                    @if ($hasWhatsApp)
                                    <div class="method-option">
                                        <input type="radio" id="whatsapp-method" name="communication-method" value="whatsapp" checked>
                                        <label for="whatsapp-method" class="method-card whatsapp-card">
                                            <div class="method-icon">
                                                <i class="fab fa-whatsapp"></i>
                                            </div>
                                            <div class="method-content">
                                                <h4 data-translate="contact.method.whatsapp.title">WhatsApp</h4>
                                                <p data-translate="contact.method.whatsapp.description">Instant messaging for immediate response</p>
                                                <span class="method-badge" data-translate="contact.method.whatsapp.badge">Recommended</span>
                                            </div>
                                        </label>
                                    </div>
                                    @endif
                                    @if ($hasEmail)
                                    <div class="method-option">
                                        <input type="radio" id="email-method" name="communication-method" value="email" @checked(! $hasWhatsApp)>
                                        <label for="email-method" class="method-card email-card">
                                            <div class="method-icon">
                                                <i class="fas fa-envelope"></i>
                                            </div>
                                            <div class="method-content">
                                                <h4 data-translate="contact.method.email.title">Email</h4>
                                                <p data-translate="contact.method.email.description">Traditional email communication</p>
                                            </div>
                                        </label>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="name">
                                        <i class="fas fa-user"></i>
                                        <span data-translate="contact.form.name.label">Full Name</span>
                                    </label>
                                    <input type="text" id="name" name="name" data-translate-placeholder="contact.form.name.placeholder" placeholder="Enter your full name" required>
                                </div>

                                <div class="form-group">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i>
                                        Email Address
                                    </label>
                                    <input type="email" id="email" name="email" placeholder="your.email@example.com" required>
                                </div>
            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="phone">
                                        <i class="fas fa-phone"></i>
                                        Phone Number
                                    </label>
                                    <input type="tel" id="phone" name="phone" placeholder="+225 XX XX XX XX">
                                </div>

                                <div class="form-group">
                                    <label for="category">
                                        <i class="fas fa-users"></i>
                                        I am a...
                                    </label>
                        <select id="category" name="category" required>
                                        <option value="">Please select</option>
                            <option value="parent">Parent</option>
                            <option value="student">Future Student</option>
                            <option value="partner">Partner</option>
                            <option value="other">Other</option>
                        </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="subject">
                                    <i class="fas fa-tag"></i>
                                    Subject
                                </label>
                                <input type="text" id="subject" name="subject" placeholder="e.g., Admission Inquiry, General Question" required>
                            </div>

                            <div class="form-group">
                                <label for="message">
                                    <i class="fas fa-comment"></i>
                                    Message
                                </label>
                                <textarea id="message" name="message" placeholder="Please tell us how we can help you..." required></textarea>
                            </div>

                            <button type="submit" class="submit-btn" id="submit-btn">
                                <i class="fab fa-whatsapp" id="submit-icon"></i>
                                <span id="submit-text">Send via WhatsApp</span>
                            </button>
                    </form>
                </div>

                    @endif

                    <div class="map-container" id="maps">
                        <div class="map-header">
                            <x-text tag="h3" :values="$page->translations('map_title')" class="map-title" />
                            <x-text tag="p" :values="$page->translations('map_subtitle')" class="map-subtitle" />
                </div>

                        @if ($campus->safeMapUrl())
                            <div class="map-wrapper">
                                <iframe src="{{ $campus->safeMapUrl() }}"
                                        title="{{ $site->name() }} Location Map"
                                        allowfullscreen=""
                                        loading="lazy"
                                        referrerpolicy="no-referrer-when-downgrade">
                                </iframe>
                            </div>
                        @endif

                        @foreach ($site->campuses() as $item)
                            <div>
                                <h4 class="campus-name">{{ $item->countryName() }}</h4>
                                <div class="location-info">
                                    <div class="info-item">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <div>
                                            <strong>Address:</strong>
                                            <span>{{ $item->address }}</span>
                                        </div>
                                    </div>
                                    @if ($item->phones)
                                        <div class="info-item">
                                            <i class="fas fa-phone"></i>
                                            <div>
                                                <strong>Phone:</strong>
                                                <span>{{ implode(' / ', $item->phones) }}</span>
                                            </div>
                                        </div>
                                    @endif
                                    @if ($item->hours)
                                        <div class="info-item">
                                            <i class="fas fa-clock"></i>
                                            <div>
                                                <strong>Office Hours:</strong>
                                                <span>{{ $item->hours }}</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
            @endif

    <x-slot:footer>
        <x-site-footer
            :ctaTitle="$page->text('cta_title')"
            :ctaText="$page->text('cta_text')"
            ctaLabel="Schedule a Visit"
            ctaIcon="fa-calendar-alt"
        />
    </x-slot:footer>

    <x-slot:dialogs>
        <x-program-dialog />
    </x-slot:dialogs>
</x-layout>
