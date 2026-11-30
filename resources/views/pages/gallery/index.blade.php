@inject('site', 'App\Support\Site')
<x-layout :title="__('Gallery').' - '.$site->name()" :description="__('Photo gallery of :school', ['school' => $site->name()])">
    <x-page-header :title="__('Gallery')" :subtitle="__('Moments from our school life')" :breadcrumb="__('Gallery')" />

    <section class="news-events-section">
        @if ($albums->isEmpty())
            <p class="news-empty">{{ __('There are no photos to show yet.') }}</p>
        @else
            <div class="gallery-grid">
                @foreach ($albums as $album)
                    <article class="gallery-item">
                        <a href="{{ lroute('gallery.show', $album->slug) }}">
                            <img src="{{ $album->photos->first()->imageUrl(App\Models\GalleryPhoto::IMAGE, 'card') }}" alt="" loading="lazy">
                            <h2>{{ $album->title }}</h2>
                            <p>{{ trans_choice(':count photo|:count photos', $album->photos->count()) }}</p>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <x-slot:footer>
        <x-site-footer :ctaTitle="__('Want to know more about our school?')" :ctaText="__('Contact us or schedule a visit')" />
    </x-slot:footer>
</x-layout>
