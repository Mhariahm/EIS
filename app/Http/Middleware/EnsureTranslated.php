<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Une page traduite n'existe que si tous ses textes le sont. */
class EnsureTranslated
{
    public function __construct(private readonly Localization $localization) {}

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();

        abort_unless($this->localization->isComplete(
            $this->localization->baseName($route?->getName()) ?? '',
            $route?->parameters() ?? [],
            app()->getLocale(),
        ), 404);

        return $next($request);
    }
}
