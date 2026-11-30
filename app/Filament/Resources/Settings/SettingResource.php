<?php

namespace App\Filament\Resources\Settings;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Filament\Resources\Settings\Pages\ListSettings;
use App\Filament\Support\ImageUpload;
use App\Models\Setting;
use App\Support\Site;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $modelLabel = 'réglages';

    protected static ?string $pluralModelLabel = 'réglages';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('École')->columnSpanFull()->schema([
                TextInput::make('value.name')->label('Nom de l\'école')->required()->maxLength(100),
                ImageUpload::make(Setting::LOGO, 'Logo')->helperText('JPEG, PNG ou WebP, 5 Mo au maximum. Vide : le logo actuel est utilisé.'),
                TextInput::make('value.notification_email')->label('E-mail de notification')->helperText('Reçoit les messages du formulaire. Vide : l\'e-mail du campus choisi est utilisé. Jamais affiché sur le site.')->email()->maxLength(255),
            ]),
            Tabs::make('Pied de page')->columnSpanFull()->tabs(array_map(
                fn (string $locale, string $label): Tab => Tab::make($label)->schema([
                    Textarea::make("value.footer_description.{$locale}")->label('Présentation courte')->maxLength(300)->rows(3),
                    TextInput::make("value.copyright.{$locale}")->label('Mention de droits')->helperText('L\'année et le symbole © sont ajoutés automatiquement.')->maxLength(150),
                ]),
                array_keys(self::LOCALES),
                self::LOCALES,
            )),
            Section::make('Réseaux sociaux')->description('Adresses complètes, commençant par https://. Un réseau sans adresse n\'apparaît pas.')->columnSpanFull()->columns(2)->schema(array_map(
                fn (string $key): TextInput => TextInput::make("value.socials.{$key}")->label(Site::SOCIALS[$key][0])->rule('url:https')->maxLength(255),
                array_keys(Site::SOCIALS),
            )),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('value.name')->label('École'),
                TextColumn::make('updated_at')->label('Modifiés le')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListSettings::route('/'), 'edit' => EditSetting::route('/{record}/edit')];
    }

    private const LOCALES = ['en' => 'Anglais', 'fr' => 'Français'];
}
