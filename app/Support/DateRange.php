<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Met en forme des dates ou des périodes pour le site public. */
class DateRange
{
    public static function medium(CarbonInterface $start, ?CarbonInterface $end = null): string
    {
        return $end === null || $end->isSameDay($start)
            ? $start->isoFormat('LL')
            : $start->isoFormat('LL').' – '.$end->isoFormat('LL');
    }

    public static function long(CarbonInterface $start, ?CarbonInterface $end = null): string
    {
        [$withYear, $withoutYear] = self::isFrench() ? ['l j F Y', 'l j F'] : ['l, F j, Y', 'l, F j'];

        if ($end === null || $end->isSameDay($start)) {
            return $start->translatedFormat($withYear);
        }

        return $start->translatedFormat($start->isSameYear($end) ? $withoutYear : $withYear).' – '.$end->translatedFormat($withYear);
    }

    /** Partie affichée sous le nom du mois. Exemples : « 6–7, 2025 », « 27 – Sep 11, 2026 ». */
    public static function days(CarbonInterface $start, ?CarbonInterface $end = null): string
    {
        $last = self::isFrench() ? 'j M Y' : 'M j, Y';

        return match (true) {
            $end === null || $end->isSameDay($start) => $start->format('j, Y'),
            $start->isSameMonth($end) => $start->format('j').'–'.$end->format('j, Y'),
            $start->isSameYear($end) => $start->format('j').' – '.$end->translatedFormat($last),
            default => $start->format('j, Y').' – '.$end->translatedFormat($last),
        };
    }

    private static function isFrench(): bool
    {
        return app()->getLocale() === 'fr';
    }
}
