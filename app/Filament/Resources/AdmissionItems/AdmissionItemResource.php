<?php

namespace App\Filament\Resources\AdmissionItems;

use App\Enums\AdmissionItemType;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\AdmissionItems\Pages\CreateAdmissionItem;
use App\Filament\Resources\AdmissionItems\Pages\EditAdmissionItem;
use App\Filament\Resources\AdmissionItems\Pages\ListAdmissionItems;
use App\Filament\Support\English;
use App\Models\AdmissionItem;
use App\Models\Campus;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class AdmissionItemResource extends Resource
{
    use Translatable;

    protected static ?string $model = AdmissionItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'École';

    protected static ?string $modelLabel = 'information d\'admission';

    protected static ?string $pluralModelLabel = 'admissions';

    protected static ?string $navigationLabel = 'Admissions';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Select::make('type')
                ->label('Type')
                ->options(AdmissionItemType::class)
                ->required()
                ->live(),
            Select::make('campus_id')
                ->label('Campus')
                ->helperText('Attention : sans campus, l\'information apparaît sur tous les campus.')
                ->placeholder('Tous les campus')
                ->relationship('campus', 'slug')
                ->getOptionLabelFromRecordUsing(fn (Campus $record): string => $record->name)
                ->preload(),
            TextInput::make('title')->label('Titre ou texte')->required(English::required())->maxLength(150)->columnSpanFull(),
            Textarea::make('description')->label('Description')->maxLength(300)->rows(3)->columnSpanFull()->visible(self::isStep(...)),
            TagsInput::make('items')
                ->label('Points à prévoir')
                ->helperText('Appuyez sur Entrée après chaque point. 8 au maximum.')
                ->rules(['max:8'])
                ->nestedRecursiveRules(['max:100'])
                ->columnSpanFull()
                ->visible(self::isStep(...)),
            Toggle::make('is_published')->label('Publier sur le site'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->label('Type')->badge()->color('gray'),
                TextColumn::make('title')->label('Titre')->wrap(),
                TextColumn::make('campus.name')->label('Campus')->placeholder('Tous'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->label('Type')->options(AdmissionItemType::class),
                SelectFilter::make('campus_id')->label('Campus')->options(fn (): array => Campus::all()->pluck('name', 'id')->all()),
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
        return [
            'index' => ListAdmissionItems::route('/'),
            'create' => CreateAdmissionItem::route('/create'),
            'edit' => EditAdmissionItem::route('/{record}/edit'),
        ];
    }

    private static function isStep(Get $get): bool
    {
        $type = $get('type');

        return ($type instanceof AdmissionItemType ? $type : AdmissionItemType::tryFrom((string) $type)) === AdmissionItemType::Step;
    }
}
