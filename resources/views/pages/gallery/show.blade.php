@inject('site', 'App\Support\Site')
<x-layout :title="$album->title.' - '.$site->name()" :description="$album->title.' - '.__('Photo album')">
    <x-page-header :title="$album->title" :subtitle="__('Photo album')" :breadcrumb="__('Gallery')" />

    <section class="news-events-section">
        <div class="gallery-grid">
            @foreach ($photos as $photo)
                <figure class="gallery-item">
                    <a href="{{ $photo->imageUrl(App\Models\GalleryPhoto::IMAGE, 'large') }}">
                        <img src="{{ $photo->imageUrl(App\Models\GalleryPhoto::IMAGE, 'card') }}" alt="{{ $photo->alt }}" loading="lazy">
                    </a>
                    @if ($photo->caption)
                        <figcaption>{{ $photo->caption }}</figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
        {{ $photos->links('components.pagination') }}
        <p class="news-empty"><a href="{{ lroute('gallery.index') }}" class="news-link"><i class="fas fa-arrow-left"></i> {{ __('All albums') }}</a></p>
    </section>

    <x-slot:footer>
        <x-site-footer :ctaTitle="__('Want to know more about our school?')" :ctaText="__('Contact us or schedule a visit')" />
    </x-slot:footer>
</x-layout>
