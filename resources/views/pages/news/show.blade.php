<x-layout
    :title="$post->title.' - '.app(App\Support\Site::class)->name()"
    :description="$post->excerpt ?? ''"
>
    @if ($isPreview)
        <x-slot:seo>
            <meta name="robots" content="noindex, nofollow">
        </x-slot:seo>
    @endif

    <x-page-header
        :title="$post->title"
        :subtitle="$post->displayDate().' · '.$post->category->name"
        breadcrumb="News & Events"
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
        <div class="news-article-body">{!! $post->safeBody() !!}</div>

        <a href="{{ route('news.index') }}" class="news-link"><i class="fas fa-arrow-left"></i> All news and events</a>
    </article>

    <x-slot:footer>
        <x-site-footer
            ctaTitle="Want to know more about our school?"
            ctaText="Contact us or schedule a visit"
            ctaLabel="Contact Us"
        />
    </x-slot:footer>
</x-layout>
