<?php

namespace App\Filament\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/** Historique d'un contenu : réservé aux administrateurs, en lecture seule. */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activitiesAsSubject';

    protected static ?string $title = 'Historique';

    private const EVENTS = [
        'created' => 'Création',
        'updated' => 'Modification',
        'deleted' => 'Suppression',
    ];

    private const FIELDS = [
        'title' => 'titre',
        'excerpt' => 'résumé',
        'body' => 'texte',
        'image_alt' => 'description de l\'image',
        'slug' => 'adresse',
        'type' => 'type',
        'status' => 'statut',
        'published_at' => 'date de publication',
        'category_id' => 'catégorie',
        'is_featured' => 'à la une',
        'youtube_id' => 'vidéo',
        'event_starts_at' => 'début',
        'event_ends_at' => 'fin',
        'event_location' => 'lieu',
        'name' => 'nom',
        'address' => 'adresse',
        'phones' => 'téléphones',
        'email' => 'e-mail',
        'admissions_email' => 'e-mail des admissions',
        'whatsapp' => 'WhatsApp',
        'hours' => 'horaires',
        'map_url' => 'carte',
        'is_primary' => 'campus principal',
        'is_published' => 'publication',
        'position' => 'ordre',
        'description' => 'description',
        'features' => 'points forts',
        'content' => 'textes',
        'value' => 'valeur',
        'handled_by' => 'personne responsable',
        'campus_id' => 'campus',
        'starts_on' => 'début',
        'ends_on' => 'fin',
        'is_confirmed' => 'vérification',
        'is_current' => 'année en cours',
        'subtitle' => 'sous-titre',
        'items' => 'points',
        'label' => 'libellé',
        'quote' => 'témoignage',
        'author_name' => 'auteur',
        'author_role' => 'fonction',
    ];

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('viewAny', Activity::class) ?? false;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i'),
                TextColumn::make('causer.name')
                    ->label('Utilisateur')
                    ->placeholder('Système'),
                TextColumn::make('event')
                    ->label('Action')
                    ->formatStateUsing(fn (string $state): string => self::EVENTS[$state] ?? $state),
                TextColumn::make('fields')
                    ->label('Champs modifiés')
                    ->state(fn (Activity $record): string => collect($record->attribute_changes['attributes'] ?? [])
                        ->keys()
                        ->map(fn (string $field): string => self::FIELDS[$field] ?? $field)
                        ->implode(', '))
                    ->wrap(),
            ])
            ->defaultSort('id', 'desc');
    }
}
