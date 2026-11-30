@php
    use App\Enums\AdmissionItemType as Type;

    $steps = $items->get(Type::Step->value, collect());
    $requirements = [
        [__('Required Documents'), 'fa-id-card', $items->get(Type::Document->value, collect())],
        [__('Next Steps'), 'fa-info-circle', $items->get(Type::NextStep->value, collect())],
    ];
    $hasRequirements = $items->has(Type::Document->value) || $items->has(Type::NextStep->value);
    $image = $page->imageUrl(App\Models\Page::ADMISSIONS_IMAGE, 'large');
    $hasIntro = filled($page->text('intro_title')) || filled($page->text('intro_body'));
@endphp
<x-layout
    :title="__('Admissions').($campus && $campuses->count() > 1 ? ' - '.$campus->name : '').' - '.$site->name()"
    :description="$page->text('description') ?? __('Admissions').' - '.$site->name()"
>
    <x-page-header
        :title="__('Admissions')"
        :subtitle="$page->text('subtitle')"
        :breadcrumb="__('Admissions')"
    />

    <x-campus-selector :campuses="$campuses" :campus="$campus" route="admissions" />

    @if ($hasIntro)
        <section class="admission-overview">
            <div class="container">
                <div class="overview-grid">
                    <div class="overview-content">
                        <x-text tag="h2" :values="$page->translations('intro_title')" />
                        {!! $page->safeHtml('intro_body') !!}

                        @if ($stats->isNotEmpty())
                            <div class="admission-stats">
                                @foreach ($stats as $stat)
                                    <div class="stat-item">
                                        <div class="stat-number">{{ $stat->value }}</div>
                                        <div class="stat-label">{{ $stat->label }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($image)
                        <div class="overview-image">
                            <img src="{{ $image }}" alt="{{ $page->text('image_alt') }}">
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($steps->isNotEmpty())
        <section class="application-process">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">{{ $page->text('steps_title') ?? __('Application Process') }}</h2>
                    <x-text tag="p" :values="$page->translations('steps_subtitle')" class="section-subtitle" />
                </div>

                <div class="process-steps">
                    @foreach ($steps as $step)
                        <div class="step-card">
                            <div class="step-number">{{ $loop->iteration }}</div>
                            <div class="step-content">
                                <h3>{{ $step->title }}</h3>
                                @if ($step->description)
                                    <p>{{ $step->description }}</p>
                                @endif
                                @if ($step->items)
                                    <ul class="step-features">
                                        @foreach ((array) $step->items as $point)
                                            <li>{{ $point }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($grades->isNotEmpty())
        <section class="grade-levels">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">{{ $page->text('classes_title') ?? __('Available Classes') }}</h2>
                    <x-text tag="p" :values="$page->translations('classes_subtitle')" class="section-subtitle" />
                </div>

                <div class="grades-grid">
                    @foreach ($grades as $grade)
                        <div class="grade-card">
                            <div class="grade-icon">
                                <i class="fas {{ $grade->icon }}"></i>
                            </div>
                            <div class="grade-content">
                                <h3>{{ $grade->name }}</h3>
                                @if ($grade->subtitle)
                                    <p class="grade-ages">{{ $grade->subtitle }}</p>
                                @endif
                                <p>{{ $grade->description }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($hasRequirements)
        <section class="admission-requirements">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">{{ $page->text('requirements_title') ?? __('Admission Requirements') }}</h2>
                    <x-text tag="p" :values="$page->translations('requirements_subtitle')" class="section-subtitle" />
                </div>

                <div class="requirements-grid">
                    @foreach ($requirements as [$title, $icon, $list])
                        @if ($list->isNotEmpty())
                            <div class="requirement-category">
                                <div class="category-header">
                                    <i class="fas {{ $icon }}"></i>
                                    <h3>{{ $title }}</h3>
                                </div>
                                <ul class="requirement-list">
                                    @foreach ($list as $item)
                                        <li>{{ $item->title }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (! $hasIntro && $items->isEmpty() && $grades->isEmpty())
        <section class="admission-overview">
            <p class="news-empty">{{ __('Admission information will be available soon.') }}</p>
        </section>
    @endif

    <x-slot:footer>
        <x-site-footer
            :ctaTitle="$page->text('footer_title')"
            :ctaText="$page->text('footer_text')"
            :ctaLabel="__('Contact Admissions')"
            :admissions="true"
        />
    </x-slot:footer>
</x-layout>
