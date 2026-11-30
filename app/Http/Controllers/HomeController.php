<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Program;
use App\Models\Stat;
use App\Models\Testimonial;
use App\Support\Site;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(Site $site): View
    {
        return view('pages.home', [
            'site' => $site,
            'page' => $site->home(),
            'programs' => Program::query()->published()->with('media')->get(),
            'stats' => Stat::query()->published()->get(),
            'testimonials' => Testimonial::query()->published()->get(),
            'posts' => Post::query()
                ->published()
                ->with(['category', 'media'])
                ->orderByDesc('is_featured')
                ->latest('published_at')
                ->latest('id')
                ->take(3)
                ->get(),
        ]);
    }
}
