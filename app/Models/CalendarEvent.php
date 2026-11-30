<?php

namespace App\Models;

use App\Enums\CalendarEventType;
use App\Enums\HolidayCategory;
use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

#[Fillable(['academic_year_id', 'academic_term_id', 'type', 'category', 'title', 'description', 'starts_on', 'ends_on', 'is_tentative', 'is_confirmed'])]
class CalendarEvent extends Model
{
    use HasTranslations, LogsChanges;

    /** @var array<int, string> */
    public array $translatable = ['title', 'description'];

    protected $attributes = ['is_tentative' => false, 'is_confirmed' => true];

    protected function casts(): array
    {
        return [
            'type' => CalendarEventType::class,
            'category' => HolidayCategory::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_tentative' => 'boolean',
            'is_confirmed' => 'boolean',
        ];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /** @return BelongsTo<AcademicTerm, $this> */
    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }
}
