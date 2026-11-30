@props(['title', 'breadcrumb', 'subtitle' => null])
<section class="page-header">
    <div class="page-header-content">
        <div class="breadcrumb">
            <a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a>
            <span><i class="fas fa-chevron-right"></i></span>
            <span>{{ $breadcrumb }}</span>
        </div>
        <h1 class="page-title">{{ $title }}</h1>
        @if (filled($subtitle))
            <p class="page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
</section>
