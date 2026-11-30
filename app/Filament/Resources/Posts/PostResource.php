<?php

namespace App\Filament\Resources\Posts;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\RelationManagers\ActivitiesRelationManager;
use App\Models\Post;
use App\Support\YouTube;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class PostResource extends Resource
{
    use Translatable;

    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'article';

    protected static ?string $pluralModelLabel = 'articles';

    protected static ?string $navigationLabel = 'Actualités';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        $isType = fn (PostType $type): Closure => fn (Get $get): bool => self::typeOf($get) === $type;

        return $schema->components([
            Section::make('Contenu')
                ->description('Choisissez la langue en haut de la page. Le titre, le résumé et le texte sont à saisir dans chaque langue.')
                ->columnSpanFull()
                ->schema([
                    Select::make('type')
                        ->label('Type')
                        ->options(PostType::class)
                        ->default(PostType::News)
                        ->required()
                        ->live(),
                    TextInput::make('title')
                        ->label('Titre')
                        ->required()
                        ->maxLength(150)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (string $operation, ?string $state, Get $get, Set $set): void {
                            if ($operation === 'create' && blank($get('slug'))) {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                    TextInput::make('slug')
                        ->label('Adresse de la page')
                        ->helperText('Exemple : journee-portes-ouvertes. Évitez de la modifier après la publication.')
                        ->required()
                        ->maxLength(160)
                        ->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/')
                        ->unique(ignoreRecord: true),
                    Textarea::make('excerpt')
                        ->label('Résumé')
                        ->required()
                        ->maxLength(300)
                        ->rows(3),
                    RichEditor::make('body')
                        ->label('Texte')
                        ->required(fn (Get $get): bool => self::typeOf($get) !== PostType::Video)
                        ->fileAttachments(false)
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'strike', 'link'],
                            ['h2', 'h3'],
                            ['blockquote', 'bulletList', 'orderedList'],
                            ['undo', 'redo'],
                        ]),
                ]),

            Section::make('Vidéo YouTube')
                ->columnSpanFull()
                ->visible($isType(PostType::Video))
                ->schema([
                    TextInput::make('youtube_id')
                        ->label('Adresse de la vidéo')
                        ->helperText('Collez le lien YouTube. Seul l\'identifiant de la vidéo est enregistré.')
                        ->required()
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (YouTube::idFrom($value) === null) {
                                $fail('Ce lien YouTube n\'est pas valide.');
                            }
                        })
                        ->dehydrateStateUsing(fn (?string $state): ?string => YouTube::idFrom($state)),
                ]),

            Section::make('Dates de l\'événement')
                ->columnSpanFull()
                ->columns(2)
                ->visible($isType(PostType::Event))
                ->schema([
                    DateTimePicker::make('event_starts_at')
                        ->label('Début')
                        ->seconds(false)
                        ->required(),
                    DateTimePicker::make('event_ends_at')
                        ->label('Fin')
                        ->seconds(false)
                        ->afterOrEqual('event_starts_at'),
                ]),

            Section::make('Image')
                ->columnSpanFull()
                ->schema([
                    SpatieMediaLibraryFileUpload::make('cover')
                        ->label('Image principale')
                        ->helperText('JPEG, PNG ou WebP, 5 Mo et 5000 × 5000 pixels au maximum.')
                        ->collection(Post::COVER)
                        // Le disque par défaut est privé : les visiteurs ne verraient pas l'image.
                        ->disk('public')
                        ->visibility('public')
                        ->image()
                        ->acceptedFileTypes(Post::IMAGE_TYPES)
                        ->maxSize(5 * 1024)
                        ->rule(Rule::dimensions()->maxWidth(5000)->maxHeight(5000))
                        ->live(),
                    TextInput::make('image_alt')
                        ->label('Description de l\'image')
                        ->helperText('Lue aux personnes malvoyantes. À saisir dans chaque langue.')
                        ->required(fn (Get $get): bool => filled($get('cover')))
                        ->maxLength(200),
                ]),

            Section::make('Publication')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('category_id')
                        ->label('Catégorie')
                        ->relationship('category', 'slug')
                        ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name)
                        ->preload()
                        ->required(),
                    Select::make('status')
                        ->label('Statut')
                        ->options(PostStatus::class)
                        ->default(PostStatus::Draft)
                        ->required(),
                    DateTimePicker::make('published_at')
                        ->label('Date de publication')
                        ->helperText('Vide : publication immédiate. Date future : publication programmée, si le statut est « Publié ».')
                        ->seconds(false),
                    Toggle::make('is_featured')
                        ->label('Mettre à la une')
                        ->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Titre')
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('category.name')
                    ->label('Catégorie'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (PostStatus $state, Post $record): string => $record->isScheduled() ? 'Programmé' : $state->getLabel())
                    ->color(fn (PostStatus $state, Post $record): string => $record->isScheduled() ? 'warning' : $state->getColor()),
                TextColumn::make('published_at')
                    ->label('Publication')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                IconColumn::make('is_featured')
                    ->label('À la une')
                    ->boolean(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(PostStatus::class),
                SelectFilter::make('type')->label('Type')->options(PostType::class),
            ])
            ->recordActions([
                self::previewAction(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function previewAction(): Action
    {
        return Action::make('preview')
            ->label('Aperçu')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->url(fn (Post $record, $livewire): string => route('news.preview', [
                'post' => $record,
                'locale' => $livewire->activeLocale ?? 'en',
            ]), shouldOpenInNewTab: true);
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }

    private static function typeOf(Get $get): ?PostType
    {
        $type = $get('type');

        return $type instanceof PostType ? $type : PostType::tryFrom((string) $type);
    }
}
