<?php

namespace App\Http\Controllers;

use App\Models\AdmissionItem;
use App\Models\GradeLevel;
use App\Models\Page;
use App\Models\Stat;
use App\Support\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdmissionsController extends Controller
{
    public function __invoke(Request $request, Site $site): View
    {
        $campus = $site->selectCampus($request->query('campus'), $site->campuses());

        return view('pages.admissions', [
            'site' => $site,
            'page' => $site->page(Page::ADMISSIONS),
            'campus' => $campus,
            'campuses' => $site->campuses(),
            'stats' => Stat::query()->published()->get(),
            'grades' => $campus
                ? GradeLevel::query()->published()->whereHas('campuses', fn ($query) => $query->whereKey($campus->id))->get()
                : collect(),
            'items' => AdmissionItem::query()->published()->forCampus($campus)->get()->groupBy(fn ($item) => $item->type->value),
        ]);
    }
}
