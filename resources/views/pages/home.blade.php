<x-layout
    title="Excellence International Schools - Premier Islamic Education in Abidjan, Côte d'Ivoire"
    description="Excellence International Schools offers premium Islamic education in English, French, and Arabic. Located in Abidjan, Côte d'Ivoire. Pre-K through 8th Grade. 'Good Readers are Leaders'"
    loaderLogo="images/logo.png"
    :loaderDelay="300"
    :loaderFade="300"
>
    <x-slot:seo>
        <meta name="title" content="Excellence International Schools - Premier Islamic Education in Abidjan, Côte d'Ivoire">
        <meta name="keywords" content="Islamic school, international school, Abidjan, Côte d'Ivoire, English education, French education, Arabic education, Islamic education, private school, primary school, middle school, bilingual education, multicultural education">
        <meta name="author" content="Excellence International Schools">
        <meta name="robots" content="index, follow">
        <meta name="language" content="English">
        <meta name="revisit-after" content="7 days">

        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ route('home') }}">
        <meta property="og:title" content="Excellence International Schools - Premier Islamic Education in Abidjan">
        <meta property="og:description" content="Premium Islamic education in English, French, and Arabic. Located in Abidjan, Côte d'Ivoire. Pre-K through 8th Grade.">
        <meta property="og:image" content="{{ asset('images/logo.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:site_name" content="Excellence International Schools">
        <meta property="og:locale" content="en_US">

        <meta property="twitter:card" content="summary_large_image">
        <meta property="twitter:url" content="{{ route('home') }}">
        <meta property="twitter:title" content="Excellence International Schools - Premier Islamic Education in Abidjan">
        <meta property="twitter:description" content="Premium Islamic education in English, French, and Arabic. Located in Abidjan, Côte d'Ivoire.">
        <meta property="twitter:image" content="{{ asset('images/logo.png') }}">

        <meta name="geo.region" content="CI">
        <meta name="geo.placename" content="Abidjan">
        <meta name="geo.position" content="5.3600;-4.0083">
        <meta name="ICBM" content="5.3600, -4.0083">

        @include('partials.home-structured-data')
    </x-slot:seo>

            <section class="hero" id="home">
                <div class="hero-overlay"></div>
                <div class="hero-content">
                    <div class="hero-text">
                        <h1 class="hero-title">
                            <span class="title-line">EXCELLENCE</span>
                            <span class="title-line">INTERNATIONAL</span>
                            <span class="title-line">SCHOOLS</span>
                        </h1>
                        <div class="hero-subtitle">
                            <span class="language-badge" data-translate="hero.languages.english">English</span>
                            <span class="language-badge" data-translate="hero.languages.french">Français</span>
                            <span class="language-badge" data-translate="hero.languages.arabic">العربية</span>
                </div>
                        <p class="hero-description">
                            <strong data-translate="hero.motto">"Good Readers are Leaders"</strong><br>
                            <span data-translate="hero.tagline">Nurturing excellence through faith-based education</span><br>
                            <em data-translate="hero.grades">Pre-K through 8th Grade</em><br>
                            <span class="hero-location">📍 Premier Islamic International School in Abidjan, Côte d'Ivoire</span>
                        </p>
                    </div>

                    <div class="hero-actions">
                        <div class="cta-buttons">
                            <a href="#contact" class="cta-btn primary">
                                <i class="fas fa-graduation-cap"></i>
                                <span data-translate="hero.cta.apply">Apply Now</span>
                            </a>
                            <a href="#maps" class="cta-btn secondary">
                                <i class="fas fa-map-marker-alt"></i>
                                <span data-translate="hero.cta.visit">Schedule Visit</span>
                            </a>
                            <a href="#contact" class="cta-btn outline">
                                <i class="fas fa-envelope"></i>
                                <span data-translate="hero.cta.contact">Contact Us</span>
                            </a>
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

            <section class="programs-section" id="programs">
                <div class="section-header">
                    <h2 class="section-title" data-translate="programs.title">Our Educational Programs</h2>
                    <p class="section-subtitle" data-translate="programs.subtitle">Comprehensive multilingual education that prepares students for global success</p>
                        </div>

                <div class="programs-grid">
                <x-program-card
                    program="english"
                    title="English Excellence"
                    excerpt="Master the global language with our comprehensive English curriculum designed for international standards."
                    :features="['International Standards', 'Global Communication']"
                    image="images/students-college.jpg"
                    imageAlt="Students learning English at Excellence International Schools in Abidjan, Côte d'Ivoire"
                    icon="fa-globe-americas"
                    popupTitle="English Excellence Program"
                    description="Our English Excellence program provides students with comprehensive language skills through immersive learning experiences. Students develop proficiency in reading, writing, speaking, and listening while engaging with contemporary literature and global perspectives. The curriculum aligns with international standards and prepares students for higher education and global careers."
                />

                <x-program-card
                    program="french"
                    title="French Excellence"
                    excerpt="Immerse in Francophone culture and master French language skills for academic and professional success."
                    :features="['Cultural Immersion', 'Academic Excellence']"
                    image="images/students-university.jpg"
                    imageAlt="French language education program at Excellence International Schools in Côte d'Ivoire"
                    icon="fa-language"
                    popupTitle="French Excellence Program"
                    description="The French Excellence program offers students an authentic Francophone education experience. Through literature, culture, and language immersion, students develop advanced French proficiency while gaining deep appreciation for French-speaking cultures worldwide. This program prepares students for French universities and international opportunities."
                />

                <x-program-card
                    program="arabic"
                    title="Arabic Windows"
                    excerpt="Connect with Islamic heritage through Arabic language mastery and cultural understanding."
                    :features="['Islamic Heritage', 'Cultural Connection']"
                    image="images/students-primary.jpg"
                    imageAlt="Arabic and Islamic studies program at Excellence International Schools in Abidjan"
                    icon="fa-mosque"
                    popupTitle="Arabic Windows Program"
                    description="Our Arabic Windows program provides students with a comprehensive understanding of Arabic language, Islamic culture, and heritage. Students learn classical and modern Arabic while exploring Islamic literature, history, and values. This program strengthens students' connection to their Islamic identity and prepares them for advanced Islamic studies."
                />
    </div>
                </section>

            <section class="about-section">
                <div class="about-container">
                    <div class="about-image">
                        <div class="image-wrapper">
                            <img src="{{ asset('images/students-college.jpg') }}" alt="Students learning at EIS">
                            <div class="image-overlay">
                                <div class="stats-grid">
                                    <div class="stat-item">
                                        <div class="stat-number">500+</div>
                                        <div class="stat-label">Students</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number">50+</div>
                                        <div class="stat-label">Teachers</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number">15+</div>
                                        <div class="stat-label">Years</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="about-content">
                        <div class="content-header">
                            <h2 class="about-title">Who We Are</h2>
                            <div class="title-decoration"></div>
                        </div>

                        <div class="about-text">
                            <p class="lead-paragraph">
                                <strong>Excellence International Group of Schools</strong> is a premier Islamic educational institution
                                in Abidjan, Côte d'Ivoire, providing high-quality bilingual and trilingual education in English, French, and Arabic
                                from Pre-K through 8th Grade in an environment of faith, virtue, and academic excellence.
                            </p>

                            <p class="description-paragraph">
                                We build an active partnership between <strong class="highlight">school, family, and community</strong>.
                                Our graduates are well-prepared to meet the challenges of higher education and global opportunities, with a strong foundation
                                in Islamic faith, morals, values, and multilingual communication skills essential for success in today's interconnected world.
                            </p>

                            <p class="description-paragraph">
                                Located in the heart of Abidjan, our students are guided to serve others and contribute positively to society. We are committed
                                to excellence and follow internationally recognized educational standards while maintaining our Islamic identity and cultural heritage.
                            </p>

                            <div class="mission-highlights">
                                <div class="highlight-item">
                                    <i class="fas fa-heart"></i>
                                    <span>Faith-Based Education</span>
                    </div>
                                <div class="highlight-item">
                                    <i class="fas fa-users"></i>
                                    <span>Community Partnership</span>
                </div>
                                <div class="highlight-item">
                                    <i class="fas fa-star"></i>
                                    <span>Excellence Standards</span>
                </div>
                            </div>

                            <a href="#contact" class="about-cta">
                                Learn More About EIS
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
            <section class="testimonial-section">
                <div class="testimonial-container">
                    <div class="testimonial-content">
                        <div class="quote-mark left">
                            <i class="fas fa-quote-left"></i>
                        </div>

                        <blockquote class="testimonial-text">
                            At Excellence International Group of Schools, we ignite curiosity and nurture faith,
                            offering young Muslims a journey of excellence to become enlightened and responsible leaders.
                        </blockquote>

                        <div class="quote-mark right">
                            <i class="fas fa-quote-right"></i>
                        </div>

                        <div class="testimonial-author">
                            <div class="author-info">
                                <h4 class="author-name">Alh. Abdul Fatah</h4>
                                <p class="author-title">Director</p>
                    </div>
                        </div>
                    </div>
                </div>
            </section>

            @if ($posts->isEmpty())
                {{-- Garde une destination au lien « Gallery » jusqu'au lot 3. --}}
                <div id="gallery"></div>
            @else
                <section class="news-events-section" id="gallery">
                    <div class="section-header">
                        <h2 class="section-title">News & Events</h2>
                        <p class="section-subtitle">Stay updated with our latest activities and achievements</p>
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

            <section class="contact-location-section">
                <div class="contact-location-container">
                    <div class="contact-form-container" id="contact">
                        <div class="form-header">
                            <h2 class="form-title" data-translate="contact.title">Contact The Director's Office</h2>
                            <p class="form-subtitle" data-translate="contact.subtitle">Fill out the form below and choose how you'd like to send your message.</p>
                        </div>

                        <form class="contact-form" id="contact-form">
                            <div class="form-group communication-method">
                                <label class="method-label">
                                    <i class="fas fa-paper-plane"></i>
                                    <span data-translate="contact.method.question">How would you like to send your message?</span>
                                </label>
                                <div class="method-options">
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
                                    <div class="method-option">
                                        <input type="radio" id="email-method" name="communication-method" value="email">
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

                    <div class="map-container" id="maps">
                        <div class="map-header">
                            <h3 class="map-title">Find Us</h3>
                            <p class="map-subtitle">Visit our campus in Abidjan, Côte d'Ivoire</p>
                </div>

                        <div class="map-wrapper">
                            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d4175.859265839304!2d-4.035590445113884!3d5.441766050352815!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xfc1954f29200f69%3A0xd81049aa234510bf!2sEXCELLENCE%20INTERNATIONAL%20SCHOOLS!5e0!3m2!1sfr!2sci!4v1757935885165!5m2!1sfr!2sci"
                                    title="Excellence International Schools Location Map"
                                    allowfullscreen=""
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade">
                            </iframe>
            </div>
            <div>

                <h4 style="font-size: 24px;margin-left: 30px;color:grey">Côte d'ivoire</h4>
                <div class="location-info">
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong>Address:</strong>
                            <span>01 BP Abidjan, Côte d'Ivoire, Abobo</span>
            </div>
        </div>
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <strong>Phone:</strong>
                            <span>(225) 050 594 4492</span>
                        </div>
                        </div>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Office Hours:</strong>
                            <span>Monday - Friday: 8:00 AM - 5:00 PM</span>
                    </div>
                </div>
                </div>
            </div>
            <div>

                <h4 style="font-size: 24px;margin-left: 30px;color:grey">Nigeria</h4>
                <div class="location-info">
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong>Address:</strong>
                            <span>01 BP Abidjan, Côte d'Ivoire, Abobo</span>
            </div>
        </div>
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <strong>Phone:</strong>
                            <span>(225) 050 594 4492</span>
                        </div>
                        </div>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Office Hours:</strong>
                            <span>Monday - Friday: 8:00 AM - 5:00 PM</span>
                    </div>
                </div>
                </div>
            </div>
                    </div>
                </div>
            </section>

    <x-slot:footer>
        <x-site-footer
            ctaTitle="Schedule a Visit at Excellence International School"
            ctaText="Experience our educational excellence firsthand"
            ctaLabel="Schedule a Visit"
            ctaIcon="fa-calendar-alt"
        />
    </x-slot:footer>

    <x-slot:dialogs>
        <x-program-dialog />
    </x-slot:dialogs>
</x-layout>
