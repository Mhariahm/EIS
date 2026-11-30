<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Met en forme des dates ou des périodes pour le site public. */
class DateRange
{
    public static function long(CarbonInterface $start, ?CarbonInterface $end = null): string
    {
        if ($end === null || $end->isSameDay($start)) {
            return $start->translatedFormat('l, F j, Y');
        }

        $from = $start->isSameYear($end) ? 'l, F j' : 'l, F j, Y';

        return $start->translatedFormat($from).' – '.$end->translatedFormat('l, F j, Y');
    }

    /** Partie affichée sous le nom du mois. Exemples : « 6–7, 2025 », « 27 – Sep 11, 2026 ». */
    public static function days(CarbonInterface $start, ?CarbonInterface $end = null): string
    {
        return match (true) {
            $end === null || $end->isSameDay($start) => $start->translatedFormat('j, Y'),
            $start->isSameMonth($end) => $start->translatedFormat('j').'–'.$end->translatedFormat('j, Y'),
            $start->isSameYear($end) => $start->translatedFormat('j').' – '.$end->translatedFormat('M j, Y'),
            default => $start->translatedFormat('j, Y').' – '.$end->translatedFormat('M j, Y'),
        };
    }
}
