<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Champ piège : invisible pour les visiteurs, mais souvent rempli par les robots.
 * Le robot reçoit une réponse normale, mais rien n'est enregistré.
 */
class RejectSpam
{
    public const FIELD = 'company_website';

    public function handle(Request $request, Closure $next): Response
    {
        return filled($request->input(self::FIELD)) ? redirect(app(Localization::class)->homeUrl()) : $next($request);
    }
}
