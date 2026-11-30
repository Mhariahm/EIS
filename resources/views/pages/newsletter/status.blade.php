@inject('site', 'App\Support\Site')
@php
    [$heading, $text, $button] = match ($state) {
        'confirm' => ['Confirm your subscription', 'Click the button below to receive our newsletter.', 'Confirm my subscription'],
        'confirmed' => ['Subscription confirmed', 'Thank you. You are now subscribed to our newsletter.', null],
        'unsubscribe' => ['Unsubscribe', 'Click the button below to stop receiving our newsletter.', 'Unsubscribe'],
        'unsubscribed' => ['You are unsubscribed', 'You will no longer receive our newsletter.', null],
        default => ['This link is no longer valid', 'It may have expired or already been used. You can subscribe again at the bottom of the page.', null],
    };
@endphp
<x-layout :title="$heading.' - '.$site->name()" :description="$heading">
    <x-slot:seo>
        <meta name="robots" content="noindex, nofollow">
    </x-slot:seo>

    <x-page-header :title="$heading" breadcrumb="Newsletter" />

    <section class="news-article">
        <p class="news-article-lead">{{ $text }}</p>
        @if ($button)
            {{-- Le formulaire est envoyé à la même adresse, avec son jeton ou sa signature. --}}
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                <button type="submit" class="form-page-button">{{ $button }}</button>
            </form>
        @endif
    </section>

    <x-slot:footer>
        <x-site-footer />
    </x-slot:footer>
</x-layout>
