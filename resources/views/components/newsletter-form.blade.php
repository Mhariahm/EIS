@inject('site', 'App\Support\Site')
<div class="newsletter" id="newsletter">
    <h5>Stay Updated</h5>
    @if (session('newsletter_status'))
        <p class="newsletter-note" role="status">Thank you. If this address is not already subscribed, you will soon receive a confirmation email.</p>
    @endif
    @if ($errors->newsletter->any())
        <p class="newsletter-note" role="alert">{{ $errors->newsletter->first() }}</p>
    @endif
    <form class="newsletter-form" method="POST" action="{{ route('newsletter.subscribe') }}">
        @csrf
        <x-honeypot />
        <input type="email" name="newsletter_email" value="{{ is_string(old('newsletter_email')) ? old('newsletter_email') : '' }}" maxlength="255" autocomplete="email" aria-label="Email address for the newsletter" placeholder="Enter your email" required>
        <button type="submit" aria-label="Subscribe to newsletter">
            <i class="fas fa-paper-plane"></i>
        </button>
    </form>
    <p class="newsletter-note">
        We only use your email to send our newsletter. You can unsubscribe at any time.
        @if (array_key_exists('privacy', $site->legalPages()))
            <a href="{{ route('legal', 'privacy') }}">Privacy Policy</a>
        @endif
    </p>
</div>
