<?php

namespace App\Http\Controllers;

use App\Enums\CalendarEventType;
use App\Models\AcademicYear;
use App\Models\Page;
use App\Support\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __invoke(Request $request, Site $site): View
    {
        $years = AcademicYear::query()->visible()->get()->keyBy('campus_id');
        $campuses = $site->campuses()->filter(fn ($campus) => $years->has($campus->id))->values();
        $campus = $site->selectCampus($request->query('campus'), $campuses);
        $year = $campus ? $years->get($campus->id) : null;
        $year?->load(['terms.events', 'events']);

        return view('pages.academic-calendar', [
            'site' => $site,
            'page' => $site->page(Page::CALENDAR),
            'campus' => $campus,
            'campuses' => $campuses,
            'year' => $year,
            // Textes traduits uniquement : une date sans titre dans la langue affichée est masquée.
            'events' => ($year?->events ?? collect())
                ->filter(fn ($event) => filled($event->getTranslation('title', app()->getLocale(), false)))
                ->groupBy(fn ($event) => $event->type->value),
            'termEventTypes' => [
                CalendarEventType::Period,
                CalendarEventType::Activity,
                CalendarEventType::Exam,
                CalendarEventType::Holiday,
                CalendarEventType::Break,
            ],
        ]);
    }
}
