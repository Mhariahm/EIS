@props(['slug', 'title', 'date', 'category', 'badge', 'image', 'imageAlt', 'excerpt', 'body'])
<div {{ $attributes->class('news-card') }} data-news="{{ $slug }}">
    <div class="news-image">
        <img src="{{ asset($image) }}" alt="{{ $imageAlt }}">
        <div class="news-badge">{{ $badge }}</div>
    </div>
    <div class="news-content">
        <div class="news-meta">
            <span class="news-date">
                <i class="fas fa-calendar-alt"></i>
                {{ $date }}
            </span>
            <span class="news-category">{{ $category }}</span>
        </div>
        <h4 class="news-title">{{ $title }}</h4>
        <p class="news-excerpt">{{ $excerpt }}</p>
        <a href="#" class="news-link" data-modal="news-modal">Learn More <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="news-details"
         data-title="{{ $title }}"
         data-date="{{ $date }}"
         data-category="{{ $category }}"
         data-image="{{ asset($image) }}"
         data-content="{{ $body }}">
    </div>
</div>
