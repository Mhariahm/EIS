@inject('site', 'App\Support\Site')
@php
    [$heading, $text, $button] = match ($state) {
        'confirm' => [__('Confirm your subscription'), __('Click the button below to receive our newsletter.'), __('Confirm my subscription')],
        'confirmed' => [__('Subscription confirmed'), __('Thank you. You are now subscribed to our newsletter.'), null],
        'unsubscribe' => [__('Unsubscribe'), __('Click the button below to stop receiving our newsletter.'), __('Unsubscribe')],
        'unsubscribed' => [__('You are unsubscribed'), __('You will no longer receive our newsletter.'), null],
        default => [__('This link is no longer valid'), __('It may have expired or already been used. You can subscribe again at the bottom of the page.'), null],
    };
@endphp
<x-layout :title="$heading.' - '.$site->name()" :description="$heading" :noindex="true">
    <x-page-header :title="$heading" :breadcrumb="__('Newsletter')" />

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
