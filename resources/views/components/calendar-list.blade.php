@props(['title', 'icon', 'events'])
<div class="holiday-category">
    <h3><i class="fas {{ $icon }}"></i> {{ $title }}</h3>
    <div class="holiday-list">
        @foreach ($events as $event)
            <div class="holiday-item">
                <div class="holiday-date">
                    <span class="month">{{ $event->starts_on->translatedFormat('F') }}</span>
                    <span class="day">{{ App\Support\DateRange::days($event->starts_on, $event->ends_on) }}</span>
                </div>
                <div class="holiday-info">
                    <h4>{{ $event->title }}</h4>
                    <x-calendar-note :event="$event" />
                </div>
            </div>
        @endforeach
    </div>
</div>
