@props(['title', 'breadcrumb', 'subtitle' => null])
<section class="page-header">
    <div class="page-header-content">
        <nav class="breadcrumb" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ lroute('home') }}"><i class="fas fa-home"></i> {{ __('Home') }}</a>
            <span aria-hidden="true"><i class="fas fa-chevron-right"></i></span>
            <span aria-current="page">{{ $breadcrumb }}</span>
        </nav>
        <h1 class="page-title">{{ $title }}</h1>
        @if (filled($subtitle))
            <p class="page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
</section>
