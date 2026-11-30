@props(['event'])
@if (filled($event->description))
    <p>{{ $event->description }}</p>
@endif
@if ($event->is_tentative)
    <p><em>Tentative date</em></p>
@endif
