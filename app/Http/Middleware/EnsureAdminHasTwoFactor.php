<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impose la double authentification aux administrateurs.
 *
 * Filament ne peut l'imposer qu'à tous les comptes : il prend cette décision
 * au chargement des routes, avant de connaître l'utilisateur.
 */
class EnsureAdminHasTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $isExempt = $request->is('admin/multi-factor-authentication/*', 'admin/logout');

        if (! $isExempt && $request->user()?->mustSetUpTwoFactor()) {
            return redirect()->guest(Filament::getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl());
        }

        return $next($request);
    }
}
