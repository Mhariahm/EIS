@if ($paginator->hasPages())
    <nav class="news-pagination" aria-label="{{ __('Page navigation') }}">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true">{{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Previous') }}</a>
        @endif

        <span aria-current="page">{{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }}</a>
        @else
            <span aria-disabled="true">{{ __('Next') }}</span>
        @endif
    </nav>
@endif
