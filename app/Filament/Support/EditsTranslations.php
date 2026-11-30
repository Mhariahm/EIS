<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

/**
 * Modification en plusieurs langues : l'anglais est obligatoire, mais les
 * autres langues peuvent être complétées petit à petit.
 *
 * Sans cela, un seul champ manquant en français empêcherait de corriger l'anglais.
 * Le site n'affiche que les traductions complètes.
 */
trait EditsTranslations
{
    use Translatable {
        fillTranslatableFormState as private fillFormState;
        handleRecordUpdate as private updateAllLocales;
    }

    protected bool $isSavingLocales = false;

    protected bool $isCheckingOtherLocale = false;

    /** Langue en cours de vérification : celle affichée, ou l'autre pendant l'enregistrement. */
    public function isCheckingEnglish(): bool
    {
        return ($this->activeLocale === 'en') !== $this->isCheckingOtherLocale;
    }

    protected function fillTranslatableFormState(array $data): void
    {
        $this->isCheckingOtherLocale = $this->isSavingLocales;

        $this->fillFormState($data);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->isSavingLocales = true;

        try {
            return $this->updateAllLocales($record, $data);
        } finally {
            $this->isSavingLocales = false;
            $this->isCheckingOtherLocale = false;
        }
    }
}
