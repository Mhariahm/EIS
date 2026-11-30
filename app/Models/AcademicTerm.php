<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Fillable(['academic_year_id', 'name', 'starts_on', 'ends_on', 'is_confirmed'])]
class AcademicTerm extends Model
{
    use HasTranslations, LogsChanges;

    /** @var array<int, string> */
    public array $translatable = ['name'];

    protected $attributes = ['is_confirmed' => true];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_confirmed' => 'boolean'];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /** @return HasMany<CalendarEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class)->orderBy('starts_on')->orderBy('id');
    }

    public function weeks(): int
    {
        return (int) ceil(($this->starts_on->diffInDays($this->ends_on) + 1) / 7);
    }
}
