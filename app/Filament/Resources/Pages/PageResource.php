<?php

namespace App\Filament\Resources\Pages;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Support\ImageUpload;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'page';

    protected static ?string $pluralModelLabel = 'pages';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Tabs::make('Textes')->columnSpanFull()->tabs(array_map(
                fn (string $locale, string $label): Tab => Tab::make($label)->schema([
                    ...self::homeFields($locale),
                    ...self::schoolFields($locale),
                    ...self::legalFields($locale),
                ]),
                array_keys(self::LOCALES),
                self::LOCALES,
            )),
            Section::make('Images')->columnSpanFull()->visible(self::isHome(...))->schema([
                ImageUpload::make(Page::HERO, 'Image de fond du haut de page')->helperText('Image décorative, recouverte de vert. 5 Mo et 5000 × 5000 pixels au maximum. Vide : l\'image actuelle est utilisée.'),
                ImageUpload::make(Page::ABOUT, 'Image de la présentation'),
            ]),
            Section::make('Image')->columnSpanFull()->visible(self::isAdmissions(...))->schema([
                ImageUpload::make(Page::ADMISSIONS_IMAGE, 'Image de la présentation'),
            ]),
            Toggle::make('is_published')->label('Publier sur le site')->helperText('La page et son lien n\'apparaissent que si le titre et le texte sont remplis.')->visible(self::isLegal(...)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label('Page')->formatStateUsing(fn (string $state): string => self::NAMES[$state] ?? $state),
                IconColumn::make('is_published')->label('Publiée')->boolean(),
                TextColumn::make('updated_at')->label('Modifiée le')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListPages::route('/'), 'edit' => EditPage::route('/{record}/edit')];
    }

    private const LOCALES = ['en' => 'Anglais', 'fr' => 'Français'];

    private const NAMES = [
        Page::HOME => 'Accueil',
        Page::CALENDAR => 'Calendrier',
        Page::ADMISSIONS => 'Admissions',
        'privacy' => 'Politique de confidentialité',
        'terms' => 'Conditions d\'utilisation',
        'legal-notice' => 'Mentions légales',
    ];

    private const TOOLBAR = [
        ['bold', 'italic', 'link'],
        ['h2', 'h3'],
        ['bulletList', 'orderedList'],
        ['undo', 'redo'],
    ];

    private static function isHome(?Page $record): bool
    {
        return $record?->key === Page::HOME;
    }

    /** @return array<int, Component> */
    private static function homeFields(string $locale): array
    {
        $required = $locale === 'en';
        $text = fn (string $field, string $label, int $max = 150): TextInput => TextInput::make("content.{$locale}.{$field}")
            ->label($label)
            ->maxLength($max);

        return array_map(fn (Section $section): Section => $section->visible(self::isHome(...)), [
            Section::make('Haut de page')->columns(2)->schema([
                Textarea::make("content.{$locale}.hero_title")->label('Titre (3 lignes au maximum)')->rows(3)->maxLength(100)->required($required)
                    ->rule('regex:/\\A[^\\n]*(\\n[^\\n]*){0,2}\\z/'),
                $text('hero_motto', 'Devise'),
                $text('hero_tagline', 'Phrase d\'accroche'),
                $text('hero_grades', 'Niveaux'),
                $text('hero_location', 'Localisation'),
            ]),
            Section::make('Présentation')->schema([
                $text('about_title', 'Titre'),
                RichEditor::make("content.{$locale}.about_body")->label('Texte')->helperText('Le premier paragraphe est mis en avant.')
                    ->fileAttachments(false)->toolbarButtons(self::TOOLBAR),
                TagsInput::make("content.{$locale}.about_highlights")->label('Points forts')->helperText('Appuyez sur Entrée après chaque point. 3 au maximum.')
                    ->rules(['max:3'])->nestedRecursiveRules(['max:40']),
                $text('about_image_alt', 'Description de l\'image', 200),
            ]),
            Section::make('Titres des autres sections')->columns(2)->schema([
                $text('programs_title', 'Programmes : titre'),
                $text('programs_subtitle', 'Programmes : sous-titre', 200),
                $text('news_title', 'Actualités : titre'),
                $text('news_subtitle', 'Actualités : sous-titre', 200),
                $text('contact_title', 'Contact : titre'),
                $text('contact_subtitle', 'Contact : sous-titre', 200),
                $text('map_title', 'Carte : titre'),
                $text('map_subtitle', 'Carte : sous-titre', 200),
                $text('cta_title', 'Invitation en bas de page : titre'),
                $text('cta_text', 'Invitation en bas de page : texte', 200),
            ]),
            Section::make('Référencement')->schema([
                $text('seo_title', 'Titre pour les moteurs de recherche', 100),
                Textarea::make("content.{$locale}.seo_description")->label('Description pour les moteurs de recherche')->maxLength(200)->rows(2),
            ]),
        ]);
    }

    private static function isLegal(?Page $record): bool
    {
        return array_key_exists((string) $record?->key, Page::LEGAL);
    }

    private static function isAdmissions(?Page $record): bool
    {
        return $record?->key === Page::ADMISSIONS;
    }

    /** @return array<int, Component> */
    private static function schoolFields(string $locale): array
    {
        $text = fn (string $field, string $label, int $max = 150): TextInput => TextInput::make("content.{$locale}.{$field}")
            ->label($label)
            ->maxLength($max);

        return [
            Section::make('Textes de la page')
                ->columns(2)
                ->visible(fn (?Page $record): bool => in_array($record?->key, Page::SCHOOL, true))
                ->schema([
                    $text('subtitle', 'Sous-titre', 200)->columnSpanFull(),
                    $text('footer_title', 'Invitation en bas de page : titre'),
                    $text('footer_text', 'Invitation en bas de page : texte', 200),
                    Textarea::make("content.{$locale}.description")->label('Description pour les moteurs de recherche')->maxLength(200)->rows(2)->columnSpanFull(),
                ]),
            Section::make('Présentation et titres des sections')
                ->columns(2)
                ->visible(self::isAdmissions(...))
                ->schema([
                    $text('intro_title', 'Présentation : titre')->columnSpanFull(),
                    RichEditor::make("content.{$locale}.intro_body")->label('Présentation : texte')
                        ->fileAttachments(false)->toolbarButtons(self::TOOLBAR)->columnSpanFull(),
                    $text('image_alt', 'Description de l\'image', 200)->columnSpanFull(),
                    $text('steps_title', 'Étapes : titre'),
                    $text('steps_subtitle', 'Étapes : sous-titre', 200),
                    $text('classes_title', 'Classes : titre'),
                    $text('classes_subtitle', 'Classes : sous-titre', 200),
                    $text('requirements_title', 'Conditions : titre'),
                    $text('requirements_subtitle', 'Conditions : sous-titre', 200),
                ]),
        ];
    }

    /** @return array<int, Component> */
    private static function legalFields(string $locale): array
    {
        $isLegal = self::isLegal(...);

        return [
            TextInput::make("content.{$locale}.title")->label('Titre')->maxLength(150)->visible($isLegal),
            RichEditor::make("content.{$locale}.body")->label('Texte')->helperText('Texte à faire valider par l\'école avant publication.')
                ->fileAttachments(false)->toolbarButtons(self::TOOLBAR)->visible($isLegal),
        ];
    }

    /** Le secrétariat ne voit que les pages qu'il peut modifier. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->unless(auth()->user()?->canManageContent(), fn (Builder $query) => $query->whereIn('key', Page::SCHOOL));
    }
}
