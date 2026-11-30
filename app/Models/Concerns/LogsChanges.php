<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** Enregistre les modifications dans l'historique, dans toutes les langues. */
trait LogsChanges
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            // Valeurs brutes : sans cela, seule la langue affichée serait comparée.
            ->useAttributeRawValues($this->translatable ?? [])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
