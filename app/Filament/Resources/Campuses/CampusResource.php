<?php

namespace App\Filament\Resources\Campuses;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Campuses\Pages\CreateCampus;
use App\Filament\Resources\Campuses\Pages\EditCampus;
use App\Filament\Resources\Campuses\Pages\ListCampuses;
use App\Filament\Support\English;
use App\Models\Campus;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class CampusResource extends Resource
{
    use Translatable;

    protected static ?string $model = Campus::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $modelLabel = 'campus';

    protected static ?string $pluralModelLabel = 'campus';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Campus')->columnSpanFull()->columns(2)->schema([
                TextInput::make('name')->label('Nom')->helperText('Exemple : Abidjan')->required(English::required())->maxLength(100),
                TextInput::make('slug')->label('Identifiant')->helperText('Lettres minuscules, chiffres et tirets. Exemple : abidjan')->required()->maxLength(100)->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/')->unique(ignoreRecord: true),
                Select::make('country')->label('Pays')->options(['CI' => 'Côte d\'Ivoire', 'NG' => 'Nigeria'])->required(),
                Textarea::make('address')->label('Adresse')->required(English::required())->maxLength(300)->rows(2),
                TextInput::make('hours')->label('Horaires')->maxLength(150),
            ]),
            Section::make('Contact')->columnSpanFull()->columns(2)->schema([
                TagsInput::make('phones')->label('Téléphones')->helperText('Avec l\'indicatif du pays. Appuyez sur Entrée après chaque numéro.')->nestedRecursiveRules(['regex:/\A[0-9 ()+.-]{6,30}\z/']),
                TextInput::make('whatsapp')->label('WhatsApp')->helperText('Uniquement des chiffres, avec l\'indicatif du pays. Exemple : 2250102030405')->regex('/\A[1-9][0-9]{7,14}\z/'),
                TextInput::make('email')->label('E-mail')->email()->maxLength(255),
                TextInput::make('admissions_email')->label('E-mail des admissions')->helperText('Vide : l\'e-mail du campus est utilisé.')->email()->maxLength(255),
            ]),
            Section::make('Carte')->columnSpanFull()->columns(2)->schema([
                Textarea::make('map_url')->label('Carte Google Maps')->helperText('Dans Google Maps : Partager, puis Intégrer une carte. Copiez seulement l\'adresse qui commence par https://www.google.com/maps/embed?')->rows(3)->columnSpanFull()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! Campus::isMapUrl($value)) {
                            $fail('Cette adresse de carte Google Maps n\'est pas valide.');
                        }
                    }),
                TextInput::make('latitude')->label('Latitude')->numeric()->minValue(-90)->maxValue(90)->requiredWith('longitude'),
                TextInput::make('longitude')->label('Longitude')->numeric()->minValue(-180)->maxValue(180)->requiredWith('latitude'),
            ]),
            Section::make('Publication')->columnSpanFull()->schema([
                Toggle::make('is_primary')->label('Campus principal')->helperText('Ses coordonnées apparaissent en bas de chaque page et dans le formulaire de contact. Il remplace l\'ancien campus principal.')->disabled(fn (?Campus $record): bool => $record?->is_primary === true),
                Toggle::make('is_published')->label('Publier sur le site')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom'),
                TextColumn::make('country')->label('Pays'),
                IconColumn::make('is_primary')->label('Principal')->boolean(),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->reorderable('position')
            ->defaultSort('position')
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListCampuses::route('/'), 'create' => CreateCampus::route('/create'), 'edit' => EditCampus::route('/{record}/edit')];
    }
}
