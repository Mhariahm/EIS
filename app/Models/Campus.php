<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\PublishesTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\Translatable\HasTranslations;

#[Fillable(['name', 'slug', 'country', 'address', 'phones', 'email', 'admissions_email', 'whatsapp', 'hours', 'latitude', 'longitude', 'map_url', 'is_primary', 'is_published', 'position'])]
class Campus extends Model
{
    use HasTranslations, LogsChanges, PublishesTranslations;

    /** @var array<int, string> */
    public array $translatable = ['name', 'address', 'hours'];

    protected function casts(): array
    {
        return ['phones' => 'array', 'is_primary' => 'boolean', 'is_published' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];
    }

    public static function requiredTranslations(): array
    {
        return ['name', 'address'];
    }

    /** @return HasMany<AcademicYear, $this> */
    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    /** @return BelongsToMany<GradeLevel, $this> */
    public function gradeLevels(): BelongsToMany
    {
        return $this->belongsToMany(GradeLevel::class);
    }

    /** @return HasMany<AdmissionItem, $this> */
    public function admissionItems(): HasMany
    {
        return $this->hasMany(AdmissionItem::class);
    }

    /** Le nouveau campus principal remplace l'ancien, en une seule opération. */
    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            if ($this->is_primary && $this->isDirty('is_primary')) {
                static::where('is_primary', true)->whereKeyNot($this->getKey())->get()
                    ->each(fn (Campus $campus) => $campus->update(['is_primary' => false]));
            }

            return parent::save($options);
        });
    }

    public function countryName(): string
    {
        return \Locale::getDisplayRegion('-'.$this->country, app()->getLocale());
    }

    /** Adresse d'intégration Google Maps, seule source de carte autorisée. */
    public static function isMapUrl(?string $url): bool
    {
        return preg_match('~\Ahttps://www\.google\.com/maps/embed\?[^\s"\'<>]+\z~', (string) $url) === 1;
    }

    public function safeMapUrl(): ?string
    {
        return self::isMapUrl($this->map_url) ? $this->map_url : null;
    }
}
