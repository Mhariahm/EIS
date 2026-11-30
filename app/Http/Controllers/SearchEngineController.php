<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\GalleryAlbum;
use App\Models\Page;
use App\Models\Post;
use App\Support\Localization;
use App\Support\Site;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;

class SearchEngineController extends Controller
{
    /** Uniquement des pages publiées, complètes et non vides, dans chaque langue. */
    public function sitemap(Localization $localization, Site $site): Response
    {
        abort_unless(config('eis.indexable'), 404);

        /** @var array<int, array{string, array<string, string>, ?CarbonInterface}> $pages */
        $pages = [
            ['home', [], null],
            ['academic-calendar', [], null],
            ['admissions', [], null],
            ['news.index', [], null],
            ['gallery.index', [], null],
        ];

        // Les autres campus ont leur propre adresse ; le premier est affiché par défaut.
        $years = AcademicYear::query()->visible(Localization::DEFAULT)->pluck('campus_id');

        foreach ($site->campuses()->filter(fn ($campus) => $years->contains($campus->id))->skip(1) as $campus) {
            $pages[] = ['academic-calendar', ['campus' => $campus->slug], null];
        }

        foreach ($site->campuses()->skip(1) as $campus) {
            $pages[] = ['admissions', ['campus' => $campus->slug], null];
        }

        foreach (array_keys(Page::LEGAL) as $key) {
            $pages[] = ['legal', ['key' => $key], null];
        }

        foreach (Post::query()->where('status', 'published')->latest('published_at')->get(['slug', 'updated_at']) as $post) {
            $pages[] = ['news.show', ['slug' => $post->slug], $post->updated_at];
        }

        foreach (GalleryAlbum::query()->where('is_published', true)->get(['slug']) as $album) {
            $pages[] = ['gallery.show', ['slug' => $album->slug], null];
        }

        $entries = [];

        foreach ($pages as [$name, $parameters, $updatedAt]) {
            $urls = [];

            foreach (array_keys(Localization::LOCALES) as $locale) {
                if ($localization->isComplete($name, array_diff_key($parameters, ['campus' => true]), $locale)) {
                    $urls[$locale] = $localization->route($name, $parameters, $locale);
                }
            }

            foreach ($urls as $url) {
                $entries[] = ['url' => $url, 'alternates' => count($urls) > 1 ? $urls : [], 'updatedAt' => $updatedAt];
            }
        }

        // Ajoutée ici : dans une vue, PHP peut prendre « <?xml » pour du code (short_open_tag).
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('sitemap', compact('entries'))->render();

        return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = config('eis.indexable')
            ? [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /preview/',
                '',
                // Robots déjà refusés par l'ancien site.
                'User-agent: AhrefsBot',
                'User-agent: MJ12bot',
                'User-agent: DotBot',
                'Disallow: /',
                '',
                'Sitemap: '.route('sitemap'),
            ]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
