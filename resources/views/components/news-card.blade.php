@props(['post'])
@php
    $isVideo = $post->videoUrl() !== null;
    $image = $post->coverUrl('card');
@endphp
<div @class(['news-card', 'event' => $post->type === App\Enums\PostType::Event, 'video' => $isVideo])>
    @if ($isVideo)
        <div class="video-container">
            <iframe src="{{ $post->videoUrl() }}"
                    title="{{ $post->title }}"
                    frameborder="0"
                    loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    allowfullscreen>
            </iframe>
            <div class="video-overlay">
                <div class="play-button">
                    <i class="fas fa-play"></i>
                </div>
            </div>
        </div>
    @elseif ($image)
        <div class="news-image">
            <img src="{{ $image }}" alt="{{ $post->image_alt }}">
            <div class="news-badge">{{ $post->is_featured ? 'Featured' : ($post->type === App\Enums\PostType::Event ? 'Event' : 'News') }}</div>
        </div>
    @endif
    <div class="news-content">
        <div class="news-meta">
            <span class="news-date">
                <i class="fas fa-calendar-alt"></i>
                {{ $post->displayDate() }}
            </span>
            <span class="news-category">{{ $post->category->name }}</span>
        </div>
        <h4 class="news-title">{{ $post->title }}</h4>
        <p class="news-excerpt">{{ $post->excerpt }}</p>
        <a href="{{ route('news.show', $post->slug) }}" class="news-link" aria-label="Learn more: {{ $post->title }}">Learn More <i class="fas fa-arrow-right"></i></a>
    </div>
</div>
