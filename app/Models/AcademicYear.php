<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Année scolaire d'un campus.
 *
 * La publication n'est pas un simple champ : elle passe par publish(), qui
 * refuse une année dont les dates sont incohérentes ou non vérifiées.
 */
#[Fillable(['campus_id', 'label', 'starts_on', 'ends_on', 'is_confirmed'])]
class AcademicYear extends Model
{
    use LogsChanges {
        getActivitylogOptions as private defaultActivitylogOptions;
    }

    protected $attributes = [
        'is_confirmed' => true,
        'is_current' => false,
        'is_published' => false,
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_confirmed' => 'boolean',
            'is_current' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()->logOnly([...$this->getFillable(), 'is_published', 'is_current']);
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /** @return HasMany<AcademicTerm, $this> */
    public function terms(): HasMany
    {
        return $this->hasMany(AcademicTerm::class)->orderBy('starts_on');
    }

    /** @return HasMany<CalendarEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class)->orderBy('starts_on')->orderBy('id');
    }

    /**
     * Année en cours, publiée, d'un campus publié.
     *
     * @param  Builder<AcademicYear>  $query
     */
    #[Scope]
    protected function visible(Builder $query, ?string $locale = null): void
    {
        $query->where('is_published', true)
            ->where('is_current', true)
            ->whereHas('campus', fn (Builder $query) => $query->published($locale));
    }

    public function overlapsAnotherYear(): bool
    {
        return static::where('campus_id', $this->campus_id)
            ->whereKeyNot($this->getKey())
            ->whereDate('starts_on', '<=', $this->ends_on)
            ->whereDate('ends_on', '>=', $this->starts_on)
            ->exists();
    }

    /**
     * Raisons qui empêchent la publication.
     *
     * @return array<int, string>
     */
    public function problems(): array
    {
        $terms = $this->terms()->get();
        $events = $this->events()->get();
        $problems = [];

        if (! $this->is_confirmed) {
            $problems[] = 'Les dates de l\'année ne sont pas vérifiées.';
        }

        if ($this->ends_on->lte($this->starts_on)) {
            $problems[] = 'L\'année se termine avant de commencer.';
        }

        if ($this->overlapsAnotherYear()) {
            $problems[] = 'Cette année chevauche une autre année du même campus.';
        }

        if ($terms->isEmpty()) {
            $problems[] = 'Il faut au moins un trimestre.';
        }

        foreach ($terms as $index => $term) {
            $name = $term->getTranslation('name', 'en', false) ?: 'Trimestre sans nom anglais';

            if ($index > 0 && $term->starts_on->lte($terms[$index - 1]->ends_on)) {
                $problems[] = "« {$name} » chevauche le trimestre précédent.";
            }

            array_push($problems, ...$this->entryProblems($name, $term, ['name']));
        }

        foreach ($events as $event) {
            $name = $event->getTranslation('title', 'en', false) ?: 'Date sans titre anglais';

            if ($event->academic_term_id !== null && ! $terms->contains('id', $event->academic_term_id)) {
                $problems[] = "« {$name} » est rattaché au trimestre d'une autre année.";
            }

            array_push($problems, ...$this->entryProblems($name, $event, ['title', 'description']));
        }

        return array_values(array_unique($problems));
    }

    /**
     * @param  array<int, string>  $texts
     * @return array<int, string>
     */
    private function entryProblems(string $name, AcademicTerm|CalendarEvent $entry, array $texts): array
    {
        $end = $entry->ends_on ?? $entry->starts_on;
        $problems = [];

        if (blank($entry->getTranslation($texts[0], 'en', false))) {
            $problems[] = "« {$name} » : le texte anglais est obligatoire.";
        }

        if (! $entry->is_confirmed) {
            $problems[] = "« {$name} » : date et textes non vérifiés.";
        }

        if ($end->lt($entry->starts_on)) {
            $problems[] = "« {$name} » se termine avant de commencer.";
        }

        if ($entry->starts_on->lt($this->starts_on) || $end->gt($this->ends_on)) {
            $problems[] = "« {$name} » est en dehors de l'année scolaire.";
        }

        // Texte resté d'une ancienne année après une copie.
        $allText = implode(' ', array_merge(...array_map(
            fn (string $field): array => array_values($entry->getTranslations($field)),
            $texts,
        )));
        preg_match_all('/\b20\d{2}\b/', $allText, $years);
        $otherYears = array_diff(array_unique($years[0]), [$this->starts_on->format('Y'), $this->ends_on->format('Y')]);

        if ($otherYears !== []) {
            $problems[] = "« {$name} » mentionne une autre année (".implode(', ', $otherYears).').';
        }

        return $problems;
    }

    /** Publie cette année et la définit comme année en cours de son campus. */
    public function publish(): void
    {
        DB::transaction(function (): void {
            // Verrou : deux publications simultanées ne peuvent pas se croiser.
            Campus::whereKey($this->campus_id)->lockForUpdate()->first();

            if (($problems = $this->problems()) !== []) {
                throw new DomainException(implode(' ', $problems));
            }

            static::where('campus_id', $this->campus_id)->where('is_current', true)->whereKeyNot($this->getKey())->get()
                ->each(fn (AcademicYear $year) => $year->forceFill(['is_current' => false])->save());

            $this->forceFill(['is_published' => true, 'is_current' => true])->save();
        });
    }

    public function unpublish(): void
    {
        $this->forceFill(['is_published' => false, 'is_current' => false])->save();
    }

    public function nextLabel(): string
    {
        return implode('-', array_map(fn (string $year): int => (int) $year + 1, explode('-', $this->label)));
    }

    /** Copie la structure en brouillon. Toutes les dates, décalées d'un an, sont à vérifier. */
    public function prepareNext(): self
    {
        return DB::transaction(function (): self {
            Campus::whereKey($this->campus_id)->lockForUpdate()->first();

            if (static::where('campus_id', $this->campus_id)->where('label', $this->nextLabel())->exists()) {
                throw new DomainException("L'année {$this->nextLabel()} existe déjà pour ce campus.");
            }

            $shift = fn (Model $entry): array => [
                'starts_on' => $entry->starts_on->addYearNoOverflow(),
                'ends_on' => $entry->ends_on?->addYearNoOverflow(),
                'is_confirmed' => false,
            ];

            $next = static::create(['campus_id' => $this->campus_id, 'label' => $this->nextLabel(), ...$shift($this)]);
            $terms = [];

            foreach ($this->terms()->get() as $term) {
                $terms[$term->id] = $next->terms()->create(['name' => $term->getTranslations('name'), ...$shift($term)])->id;
            }

            foreach ($this->events()->get() as $event) {
                $next->events()->create([
                    'academic_term_id' => $terms[$event->academic_term_id] ?? null,
                    'type' => $event->type,
                    'category' => $event->category,
                    'title' => $event->getTranslations('title'),
                    'description' => $event->getTranslations('description'),
                    'is_tentative' => $event->is_tentative,
                    ...$shift($event),
                ]);
            }

            return $next;
        });
    }
}
