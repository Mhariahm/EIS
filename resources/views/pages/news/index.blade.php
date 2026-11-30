<x-layout
    :title="'News & Events - '.app(App\Support\Site::class)->name()"
    :description="'News and events from '.app(App\Support\Site::class)->name()"
>
    <x-page-header
        title="News & Events"
        subtitle="Stay updated with our latest activities and achievements"
        breadcrumb="News & Events"
    />

    <section class="news-events-section">
        <div class="news-container">
            @if ($categories->isNotEmpty())
                <nav class="news-filters" aria-label="News categories">
                    <a href="{{ route('news.index') }}" @class(['active' => ! $category]) @if (! $category) aria-current="page" @endif>All</a>
                    @foreach ($categories as $item)
                        <a href="{{ route('news.index', ['category' => $item->slug]) }}" @class(['active' => $item->is($category)]) @if ($item->is($category)) aria-current="page" @endif>{{ $item->name }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($posts->isEmpty())
                <p class="news-empty">There is no news to show yet.</p>
            @else
                <div class="news-grid">
                    @foreach ($posts as $post)
                        <x-news-card :post="$post" />
                    @endforeach
                </div>
                {{ $posts->links('components.pagination') }}
            @endif
        </div>
    </section>

    <x-slot:footer>
        <x-site-footer
            ctaTitle="Want to know more about our school?"
            ctaText="Contact us or schedule a visit"
            ctaLabel="Contact Us"
        />
    </x-slot:footer>
</x-layout>
