@inject('site', 'App\Support\Site')
@props(['logo', 'delay', 'fade'])
<div id="loading-screen" class="loading-screen" aria-hidden="true" data-delay="{{ $delay }}" data-fade="{{ $fade }}">
    <div class="loading-content">
        <div class="loading-logo">
            <img src="{{ $site->logo($logo) }}" alt="" class="logo-spin">
        </div>
        <div class="loading-text">{{ $site->name() }}</div>
        <div class="loading-spinner"></div>
    </div>
</div>
