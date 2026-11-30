<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\NewsCategory;
use App\Models\Post;
use App\Support\Localization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $slug = $request->query('category');
        $category = is_string($slug) && $slug !== ''
            ? NewsCategory::where('slug', $slug)->firstOrFail()
            : null;

        return view('pages.news.index', [
            'category' => $category,
            'categories' => NewsCategory::whereHas('posts', fn ($query) => $query->published())->orderBy('slug')->get(),
            'posts' => Post::query()
                ->published()
                ->when($category, fn ($query) => $query->whereBelongsTo($category, 'category'))
                ->with(['category', 'media'])
                ->latest('published_at')
                ->latest('id')
                ->paginate(9)
                ->withQueryString(),
        ]);
    }

    public function show(string $slug): View
    {
        return view('pages.news.show', [
            'post' => Post::query()->published()->with(['category', 'media'])->where('slug', $slug)->firstOrFail(),
            'isPreview' => false,
        ]);
    }

    /** Aperçu d'un article non publié. Les droits sont vérifiés par la route. */
    public function preview(Request $request, Post $post): Response
    {
        $locale = $request->query('locale');
        SetLocale::use(is_string($locale) && array_key_exists($locale, Localization::LOCALES) ? $locale : Localization::DEFAULT);

        return response()
            ->view('pages.news.show', ['post' => $post->load(['category', 'media']), 'isPreview' => true])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
