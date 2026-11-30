<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Contenu public s'il est publié et traduit dans la langue demandée.
 * Les contenus suivent l'ordre choisi dans l'administration.
 */
trait PublishesTranslations
{
    /** @return array<int, string> */
    abstract public static function requiredTranslations(): array;

    /** @param Builder<static> $query */
    #[Scope]
    protected function published(Builder $query, ?string $locale = null): void
    {
        $locale ??= app()->getLocale();
        $query->where('is_published', true);

        foreach (static::requiredTranslations() as $field) {
            $query->whereNotNull("{$field}->{$locale}")->where("{$field}->{$locale}", '!=', '');
        }

        $query->orderBy('position')->orderBy('id');
    }
}
