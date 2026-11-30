<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CalendarEventType: string implements HasLabel
{
    case KeyDate = 'key_date';
    case Period = 'period';
    case Activity = 'activity';
    case Holiday = 'holiday';
    case Break = 'break';
    case Exam = 'exam';

    public function getLabel(): string
    {
        return match ($this) {
            self::KeyDate => 'Date clé',
            self::Period => 'Période de cours',
            self::Activity => 'Activité',
            self::Holiday => 'Jour férié',
            self::Break => 'Vacances ou congé',
            self::Exam => 'Examen',
        };
    }

    /** Titre du groupe dans les trimestres, sur le site public. */
    public function heading(): string
    {
        return match ($this) {
            self::KeyDate => __('Key Dates'),
            self::Period => __('Teaching Periods'),
            self::Activity => __('School Activities'),
            self::Holiday => __('Celebrations & Holidays'),
            self::Break => __('Breaks & Vacation'),
            self::Exam => __('Examinations'),
        };
    }
}
