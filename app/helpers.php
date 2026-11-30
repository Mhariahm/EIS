<?php

use App\Support\Localization;

if (! function_exists('lroute')) {
    /**
     * Adresse d'une page publique dans la langue affichée.
     *
     * @param  array<string, mixed>|string  $parameters
     */
    function lroute(string $name, array|string $parameters = []): string
    {
        return app(Localization::class)->route($name, (array) $parameters);
    }
}
