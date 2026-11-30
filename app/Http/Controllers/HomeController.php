<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.home', [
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
