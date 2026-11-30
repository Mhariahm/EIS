@props(['site'])
@php
    use App\Enums\ContactCategory;
    use App\Enums\ContactChannel;

    // Un visiteur peut envoyer autre chose que du texte : on ne réaffiche que du texte.
    $old = fn (string $field): ?string => is_string(old($field)) ? old($field) : null;
    $campuses = $site->contactCampuses();
    $hasWhatsApp = $campuses->contains(fn ($campus) => filled($campus->whatsapp));
    $channel = $old('channel') ?? ($hasWhatsApp && filled($campuses->first()?->whatsapp) ? ContactChannel::WhatsApp->value : ContactChannel::Email->value);
    $months = config('eis.message_retention_months');
    $bag = $errors->contact;
    $whatsAppUrl = session('whatsapp_url');
@endphp

@if (session('contact_status'))
    <div class="form-message success" role="status">
        <p><strong>Thank you. Your message has been saved.</strong></p>
        @if ($whatsAppUrl)
            <p>To also send it on WhatsApp, open the link below, then press Send in WhatsApp.</p>
            <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener noreferrer" class="form-page-button">
                <i class="fab fa-whatsapp"></i> Open WhatsApp
            </a>
        @endif
    </div>
@endif

@if ($bag->any())
    <div class="form-message failure" role="alert">
        <p><strong>Your message has not been sent.</strong> Please check the following:</p>
        <ul>
            @foreach ($bag->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form class="contact-form" id="contact-form" method="POST" action="{{ route('contact.store') }}">
    @csrf
    <x-honeypot />

    <div class="form-group communication-method">
        <span class="method-label" id="method-label">
            <i class="fas fa-paper-plane"></i>
            <span data-translate="contact.method.question">How would you like to send your message?</span>
        </span>
        <div class="method-options" role="radiogroup" aria-labelledby="method-label">
            @if ($hasWhatsApp)
                <div class="method-option">
                    <input type="radio" id="whatsapp-method" name="channel" value="whatsapp" @checked($channel === 'whatsapp')>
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
            <div class="method-option">
                <input type="radio" id="email-method" name="channel" value="email" @checked($channel !== 'whatsapp')>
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

    @if ($campuses->count() > 1)
        <div class="form-group">
            <label for="campus">
                <i class="fas fa-school"></i>
                Campus
            </label>
            <select id="campus" name="campus" required>
                @foreach ($campuses as $campus)
                    <option value="{{ $campus->slug }}" @selected(old('campus') === $campus->slug)>{{ $campus->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="form-row">
        <div class="form-group">
            <label for="name">
                <i class="fas fa-user"></i>
                <span data-translate="contact.form.name.label">Full Name</span>
            </label>
            <input type="text" id="name" name="name" value="{{ $old('name') }}" maxlength="100" autocomplete="name" data-translate-placeholder="contact.form.name.placeholder" placeholder="Enter your full name" @class(['error' => $bag->has('name')]) required>
        </div>

        <div class="form-group">
            <label for="email">
                <i class="fas fa-envelope"></i>
                Email Address
            </label>
            <input type="email" id="email" name="email" value="{{ $old('email') }}" maxlength="255" autocomplete="email" placeholder="your.email@example.com" @class(['error' => $bag->has('email')]) required>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="phone">
                <i class="fas fa-phone"></i>
                Phone Number
            </label>
            <input type="tel" id="phone" name="phone" value="{{ $old('phone') }}" maxlength="30" autocomplete="tel" placeholder="+225 XX XX XX XX" @class(['error' => $bag->has('phone')])>
        </div>

        <div class="form-group">
            <label for="category">
                <i class="fas fa-users"></i>
                I am a...
            </label>
            <select id="category" name="category" required>
                <option value="">Please select</option>
                @foreach (ContactCategory::cases() as $category)
                    <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->publicLabel() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="form-group">
        <label for="subject">
            <i class="fas fa-tag"></i>
            Subject
        </label>
        <input type="text" id="subject" name="subject" value="{{ $old('subject') }}" maxlength="150" placeholder="e.g., Admission Inquiry, General Question" @class(['error' => $bag->has('subject')]) required>
    </div>

    <div class="form-group">
        <label for="message">
            <i class="fas fa-comment"></i>
            Message
        </label>
        <textarea id="message" name="message" maxlength="3000" placeholder="Please tell us how we can help you..." required>{{ $old('message') }}</textarea>
    </div>

    <p class="form-privacy">
        We only use your details to answer your request. They are deleted from this site after {{ $months }} {{ Str::plural('month', $months) }}.
        Please do not include medical or other sensitive information.
        @if (array_key_exists('privacy', $site->legalPages()))
            <a href="{{ route('legal', 'privacy') }}">Privacy Policy</a>
        @endif
    </p>

    <button type="submit" class="submit-btn {{ $channel === 'whatsapp' ? 'whatsapp-btn' : 'email-btn' }}" id="submit-btn">
        <i class="{{ $channel === 'whatsapp' ? 'fab fa-whatsapp' : 'fas fa-envelope' }}" id="submit-icon"></i>
        <span id="submit-text">{{ $channel === 'whatsapp' ? 'Send via WhatsApp' : 'Send via Email' }}</span>
    </button>
</form>
