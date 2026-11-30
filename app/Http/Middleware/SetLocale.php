<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Langue du site public, donnée par l'adresse de la page. */
class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale): Response
    {
        self::use($locale);

        return $next($request);
    }

    /** Un texte absent reste vide : il n'est jamais remplacé par une autre langue. */
    public static function use(string $locale): void
    {
        app()->setLocale($locale);
        config(['app.fallback_locale' => $locale]);
    }
}
