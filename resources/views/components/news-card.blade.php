@props(['post', 'heading' => 'h2'])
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
            <div class="news-badge">{{ $post->is_featured ? __('Featured') : ($post->type === App\Enums\PostType::Event ? __('Event') : __('News')) }}</div>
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
        <{{ $heading }} class="news-title">{{ $post->title }}</{{ $heading }}>
        <p class="news-excerpt">{{ $post->excerpt }}</p>
        <a href="{{ lroute('news.show', $post->slug) }}" class="news-link" aria-label="{{ __('Learn more: :title', ['title' => $post->title]) }}">{{ __('Learn More') }} <i class="fas fa-arrow-right"></i></a>
    </div>
</div>
