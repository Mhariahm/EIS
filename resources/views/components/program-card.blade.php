@props(['program'])
{{-- Copie non recadrée : le CSS choisit le cadrage, différent sur mobile. --}}
@php($image = $program->imageUrl(App\Models\Program::IMAGE, 'large'))
<div class="program-card" data-program="{{ $program->slug }}" role="button" tabindex="0">
    @if ($image)
        <div class="program-image">
            <img src="{{ $image }}" alt="{{ $program->image_alt }}">
            <div class="program-overlay">
                <div class="program-icon">
                    <i class="fas {{ $program->icon }}"></i>
                </div>
            </div>
        </div>
    @endif
    <div class="program-content">
        <x-text tag="h3" :values="$program->getTranslations('title')" class="program-title" />
        <x-text tag="p" :values="$program->getTranslations('excerpt')" class="program-description" />
        <div class="program-features">
            @foreach ((array) $program->features as $index => $feature)
                <x-text :values="['en' => $program->getTranslation('features', 'en', false)[$index] ?? null, 'fr' => $program->getTranslation('features', 'fr', false)[$index] ?? null]" class="feature-tag" />
            @endforeach
        </div>
    </div>
    <div class="program-details"
         data-title="{{ $program->title }}"
         data-description="{{ $program->description }}"
         data-image="{{ $image }}">
    </div>
</div>
