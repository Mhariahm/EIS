@inject('site', 'App\Support\Site')
<div id="popup" class="modern-popup" role="dialog" aria-modal="true" aria-labelledby="popup-title">
    <div class="popup-backdrop"></div>
  <div class="popup-content">
        <div class="popup-header">
            <h2 class="popup-title" id="popup-title">{{ __('Program Details') }}</h2>
            <button type="button" class="popup-close" aria-label="{{ __('Close') }}">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="popup-body">
            <div class="popup-image">
                <img src="" alt="" class="program-popup-img">
            </div>
            <div class="popup-text">
                <p class="popup-description"></p>
            </div>
        </div>
        <div class="popup-footer">
            @if ($site->canContact())
            <a href="#contact" class="popup-cta">
                <i class="fas fa-envelope"></i>
                {{ __('Learn More') }}
            </a>
            @endif
        </div>
  </div>
</div>
