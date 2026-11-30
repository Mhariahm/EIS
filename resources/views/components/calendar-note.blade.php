@props(['event'])
@if (filled($event->description))
    <p>{{ $event->description }}</p>
@endif
@if ($event->is_tentative)
    <p><em>{{ __('Tentative date') }}</em></p>
@endif
