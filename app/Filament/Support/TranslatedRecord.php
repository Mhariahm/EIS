<?php

namespace App\Filament\Support;

use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;

/** Affiche toutes les langues d'un contenu modifié dans une fenêtre. */
class TranslatedRecord
{
    public static function editAction(): EditAction
    {
        return EditAction::make()->mutateRecordDataUsing(function (array $data, Model $record): array {
            foreach ($record->getTranslatableAttributes() as $field) {
                $data[$field] = $record->getTranslations($field);
            }

            return $data;
        });
    }
}
