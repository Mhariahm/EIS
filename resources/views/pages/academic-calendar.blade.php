@php
    use App\Enums\CalendarEventType as Type;
    use App\Enums\HolidayCategory;
    use App\Support\DateRange;

    $title = trim(__('Academic Calendar').' '.$year?->label);
    $keyDates = $events->get(Type::KeyDate->value, collect());
    $holidays = $events->get(Type::Holiday->value, collect())->groupBy(fn ($event) => $event->category?->value);
    $breaks = $events->get(Type::Break->value, collect());
    $exams = $events->get(Type::Exam->value, collect());
    $terms = ($year?->terms ?? collect())->filter(fn ($term) => filled($term->getTranslation('name', app()->getLocale(), false)));
    $hasHolidays = $holidays->isNotEmpty() || $breaks->isNotEmpty();
@endphp
<x-layout
    :title="$title.($campus && $campuses->count() > 1 ? ' - '.$campus->name : '').' - '.$site->name()"
    :description="$page->text('description') ?? $title.' - '.$site->name()"
>
    <x-page-header
        :title="$title"
        :subtitle="$page->text('subtitle')"
        :breadcrumb="__('Academic Calendar')"
    />

    <x-campus-selector :campuses="$campuses" :campus="$campus" route="academic-calendar" />

    @if (! $year)
        <section class="calendar-content">
            <p class="news-empty">{{ __('The academic calendar will be available soon.') }}</p>
        </section>
    @else
        <section class="calendar-navigation">
            <div class="container">
                <div class="calendar-tabs">
                    <button class="tab-btn active" data-tab="academic-year">
                        <i class="fas fa-calendar-alt"></i>
                        {{ __('Academic Year') }}
                    </button>
                    <button class="tab-btn" data-tab="semester-dates">
                        <i class="fas fa-graduation-cap"></i>
                        {{ __('Term Dates') }}
                    </button>
                    @if ($hasHolidays)
                        <button class="tab-btn" data-tab="holidays">
                            <i class="fas fa-star"></i>
                            {{ __('Holidays & Breaks') }}
                        </button>
                    @endif
                    @if ($exams->isNotEmpty())
                        <button class="tab-btn" data-tab="exams">
                            <i class="fas fa-clipboard-check"></i>
                            {{ __('Exam Schedule') }}
                        </button>
                    @endif
                </div>
            </div>
        </section>

        <section class="calendar-content" id="academic-year">
            <div class="container">
                <div class="calendar-grid">
                    <div class="calendar-card">
                        <div class="calendar-header">
                            <h2>{{ __(':year Academic Year', ['year' => $year->label]) }}</h2>
                            @if (today()->between($year->starts_on, $year->ends_on))
                                <div class="academic-year-badge">{{ __('Current Year') }}</div>
                            @elseif ($year->ends_on->isPast())
                                <div class="academic-year-badge">{{ __('Past Year') }}</div>
                            @endif
                        </div>
                        <div class="calendar-body">
                            <div class="year-overview">
                                <div class="year-stat">
                                    <div class="stat-number">{{ $terms->count() }}</div>
                                    <div class="stat-label">{{ trans_choice('Term|Terms', $terms->count()) }}</div>
                                </div>
                                <div class="year-stat">
                                    <div class="stat-number">{{ $year->starts_on->format('Y') }}</div>
                                    <div class="stat-label">{{ __('Start Year') }}</div>
                                </div>
                                <div class="year-stat">
                                    <div class="stat-number">{{ $year->ends_on->format('Y') }}</div>
                                    <div class="stat-label">{{ __('End Year') }}</div>
                                </div>
                            </div>

                            @if ($keyDates->isNotEmpty())
                                <div class="key-dates">
                                    <h3>{{ __('Key Dates') }}</h3>
                                    @foreach ($keyDates as $event)
                                        <div class="date-item">
                                            <div class="date-info">
                                                <span class="date-month">{{ $event->starts_on->translatedFormat('F') }}</span>
                                                <span class="date-day">{{ $event->starts_on->format('j') }}</span>
                                            </div>
                                            <div class="date-description">
                                                <strong>{{ $event->title }}</strong>
                                                <x-calendar-note :event="$event" />
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="calendar-content" id="semester-dates" style="display: none;">
            <div class="container">
                <div class="semester-grid">
                    @foreach ($terms as $term)
                        @php($termEvents = $term->events->filter(fn ($event) => filled($event->getTranslation('title', app()->getLocale(), false)))->groupBy(fn ($event) => $event->type->value))
                        <div class="semester-card">
                            <div class="semester-header">
                                <h3>{{ $term->name }}</h3>
                                <span class="semester-duration">{{ DateRange::long($term->starts_on, $term->ends_on) }} ({{ trans_choice(':count week|:count weeks', $term->weeks()) }})</span>
                            </div>
                            <div class="semester-body">
                                <div class="term-schedule">
                                    @foreach ($termEventTypes as $type)
                                        @if ($termEvents->has($type->value))
                                            <div class="term-item">
                                                <h4>{{ $type->heading() }}</h4>
                                                <ul class="term-events">
                                                    @foreach ($termEvents[$type->value] as $event)
                                                        <li>
                                                            <strong>{{ $event->title }}:</strong> {{ DateRange::long($event->starts_on, $event->ends_on) }}
                                                            <x-calendar-note :event="$event" />
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($hasHolidays)
            <section class="calendar-content" id="holidays" style="display: none;">
                <div class="container">
                    <div class="holidays-grid">
                        @foreach (HolidayCategory::cases() as $category)
                            @if ($holidays->has($category->value))
                                <x-calendar-list :title="$category->heading()" :icon="$category->icon()" :events="$holidays[$category->value]" />
                            @endif
                        @endforeach
                        @if ($breaks->isNotEmpty())
                            <x-calendar-list :title="__('School Breaks')" icon="fa-calendar-week" :events="$breaks" />
                        @endif
                    </div>
                </div>
            </section>
        @endif

        @if ($exams->isNotEmpty())
            <section class="calendar-content" id="exams" style="display: none;">
                <div class="container">
                    <div class="holidays-grid">
                        <x-calendar-list :title="__('Exam Schedule')" icon="fa-clipboard-check" :events="$exams" />
                    </div>
                </div>
            </section>
        @endif
    @endif

    <x-slot:footer>
        <x-site-footer
            :ctaTitle="$page->text('footer_title')"
            :ctaText="$page->text('footer_text')"
        />
    </x-slot:footer>
</x-layout>
