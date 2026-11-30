<x-layout
    :title="$post->title.' - '.app(App\Support\Site::class)->name()"
    :description="$post->excerpt ?? ''"
    :image="$post->coverUrl('large')"
    :type="$post->type === App\Enums\PostType::News ? 'article' : 'website'"
    :noindex="$isPreview"
    :structuredData="$isPreview ? null : App\Support\StructuredData::post($post, app(App\Support\Site::class))"
>
    <x-page-header
        :title="$post->title"
        :subtitle="$post->displayDate().' · '.$post->category->name"
        :breadcrumb="__('News & Events')"
    />

    @if ($isPreview)
        <p class="preview-banner" role="status">Aperçu réservé à l'équipe : cette page n'est pas l'article public.</p>
    @endif

    <article class="news-article">
        @if ($post->videoUrl())
            <div class="news-article-video">
                <iframe src="{{ $post->videoUrl() }}"
                        title="{{ $post->title }}"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen></iframe>
            </div>
        @elseif ($post->coverUrl('large'))
            <img class="news-article-cover" src="{{ $post->coverUrl('large') }}" alt="{{ $post->image_alt }}">
        @endif

        <p class="news-article-lead">{{ $post->excerpt }}</p>

        {{-- Seul contenu non échappé du site : il est nettoyé par App\Support\ArticleHtml. --}}
        @if ($post->type === App\Enums\PostType::Event && filled($post->event_location))
            <p class="news-article-location"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> <strong>{{ __('Venue') }}</strong> {{ $post->event_location }}</p>
        @endif

        <div class="news-article-body">{!! $post->safeBody() !!}</div>

        <a href="{{ lroute('news.index') }}" class="news-link"><i class="fas fa-arrow-left"></i> {{ __('All news and events') }}</a>
    </article>

    <x-slot:footer>
        <x-site-footer
            :ctaTitle="__('Want to know more about our school?')"
            :ctaText="__('Contact us or schedule a visit')"
        />
    </x-slot:footer>
</x-layout>
