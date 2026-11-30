<?php

namespace App\Http\Controllers;

use App\Models\GalleryAlbum;
use Illuminate\Contracts\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        return view('pages.gallery.index', [
            'albums' => GalleryAlbum::query()
                ->published()
                ->whereHas('photos', fn ($query) => $query->visible())
                ->with(['photos' => fn ($query) => $query->visible()->with('media')])
                ->get(),
        ]);
    }

    public function show(string $slug): View
    {
        $album = GalleryAlbum::query()->published()->where('slug', $slug)->firstOrFail();
        $photos = $album->photos()->visible()->with('media')->paginate(24);

        abort_if($photos->total() === 0, 404);

        return view('pages.gallery.show', compact('album', 'photos'));
    }
}
