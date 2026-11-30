@inject('site', 'App\Support\Site')
<div class="newsletter" id="newsletter">
    <h3>{{ __('Stay Updated') }}</h3>
    @if (session('newsletter_status'))
        <p class="newsletter-note" role="status">{{ __('Thank you. If this address is not already subscribed, you will soon receive a confirmation email.') }}</p>
    @endif
    @if ($errors->newsletter->any())
        <p class="newsletter-note" role="alert">{{ $errors->newsletter->first() }}</p>
    @endif
    <form class="newsletter-form" method="POST" action="{{ lroute('newsletter.subscribe') }}">
        @csrf
        <x-honeypot />
        <input type="email" name="newsletter_email" value="{{ is_string(old('newsletter_email')) ? old('newsletter_email') : '' }}" maxlength="255" autocomplete="email" aria-label="{{ __('Email address for the newsletter') }}" placeholder="{{ __('Enter your email') }}" required>
        <button type="submit" aria-label="{{ __('Subscribe to newsletter') }}">
            <i class="fas fa-paper-plane"></i>
        </button>
    </form>
    <p class="newsletter-note">
        {{ __('We only use your email to send our newsletter. You can unsubscribe at any time.') }}
        @if (array_key_exists('privacy', $site->legalPages()))
            <a href="{{ lroute('legal', 'privacy') }}">{{ __('Privacy Policy') }}</a>
        @endif
    </p>
</div>
