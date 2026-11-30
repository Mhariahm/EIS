<x-layout
    :title="__('News & Events').' - '.app(App\Support\Site::class)->name()"
    :description="__('News and events from :school', ['school' => app(App\Support\Site::class)->name()])"
>
    <x-page-header
        :title="__('News & Events')"
        :subtitle="__('Stay updated with our latest activities and achievements')"
        :breadcrumb="__('News & Events')"
    />

    <section class="news-events-section">
        <div class="news-container">
            @if ($categories->isNotEmpty())
                <nav class="news-filters" aria-label="{{ __('News categories') }}">
                    <a href="{{ lroute('news.index') }}" @class(['active' => ! $category]) @if (! $category) aria-current="page" @endif>{{ __('All') }}</a>
                    @foreach ($categories as $item)
                        <a href="{{ lroute('news.index', ['category' => $item->slug]) }}" @class(['active' => $item->is($category)]) @if ($item->is($category)) aria-current="page" @endif>{{ $item->name }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($posts->isEmpty())
                <p class="news-empty">{{ __('There is no news to show yet.') }}</p>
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
            :ctaTitle="__('Want to know more about our school?')"
            :ctaText="__('Contact us or schedule a visit')"
        />
    </x-slot:footer>
</x-layout>
