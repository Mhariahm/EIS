{{-- Champ piège pour les robots, caché aux visiteurs et aux lecteurs d'écran. --}}
<div class="form-extra" aria-hidden="true">
    <label>{{ __('Leave this field empty') }}
        <input type="text" name="{{ App\Http\Middleware\RejectSpam::FIELD }}" value="" tabindex="-1" autocomplete="off">
    </label>
</div>
