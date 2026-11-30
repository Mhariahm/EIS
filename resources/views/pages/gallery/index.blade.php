@inject('site', 'App\Support\Site')
<x-layout :title="'Gallery - '.$site->name()" :description="'Photo gallery of '.$site->name()">
    <x-page-header title="Gallery" subtitle="Moments from our school life" breadcrumb="Gallery" />

    <section class="news-events-section">
        @if ($albums->isEmpty())
            <p class="news-empty">There are no photos to show yet.</p>
        @else
            <div class="gallery-grid">
                @foreach ($albums as $album)
                    <article class="gallery-item">
                        <a href="{{ route('gallery.show', $album->slug) }}">
                            <img src="{{ $album->photos->first()->imageUrl(App\Models\GalleryPhoto::IMAGE, 'card') }}" alt="" loading="lazy">
                            <h2>{{ $album->title }}</h2>
                            <p>{{ $album->photos->count() }} {{ Str::plural('photo', $album->photos->count()) }}</p>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <x-slot:footer>
        <x-site-footer ctaTitle="Want to know more about our school?" ctaText="Contact us or schedule a visit" />
    </x-slot:footer>
</x-layout>
