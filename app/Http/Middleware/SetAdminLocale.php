<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** L'administration est en français, quelle que soit la langue du site public. */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('fr');
        // Dans l'administration, un texte non traduit s'affiche en anglais.
        config(['app.fallback_locale' => 'en']);

        return $next($request);
    }
}
