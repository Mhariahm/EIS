@props(['program', 'title', 'excerpt', 'features', 'image', 'imageAlt', 'icon', 'popupTitle', 'description'])
<div class="program-card" data-program="{{ $program }}">
    <div class="program-image">
        <img src="{{ asset($image) }}" alt="{{ $imageAlt }}">
        <div class="program-overlay">
            <div class="program-icon">
                <i class="fas {{ $icon }}"></i>
            </div>
        </div>
    </div>
    <div class="program-content">
        <h3 class="program-title" data-translate="programs.{{ $program }}.title">{{ $title }}</h3>
        <p class="program-description" data-translate="programs.{{ $program }}.description">{{ $excerpt }}</p>
        <div class="program-features">
            @foreach ($features as $feature)
                <span class="feature-tag" data-translate="programs.{{ $program }}.feature{{ $loop->iteration }}">{{ $feature }}</span>
            @endforeach
        </div>
    </div>
    <div class="program-details"
         data-title="{{ $popupTitle }}"
         data-description="{{ $description }}"
         data-image="{{ asset($image) }}">
    </div>
</div>
