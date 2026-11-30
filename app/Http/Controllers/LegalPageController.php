<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Contracts\View\View;

class LegalPageController extends Controller
{
    public function __invoke(string $key): View
    {
        $page = Page::where('key', $key)->firstOrFail();
        abort_unless($page->isPublic(), 404);

        return view('pages.legal', compact('page'));
    }
}
