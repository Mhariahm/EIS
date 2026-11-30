<?php

namespace App\Filament\Resources\ContactMessages;

use App\Enums\ContactCategory;
use App\Enums\ContactStatus;
use App\Enums\Role;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\ContactMessages\Pages\EditContactMessage;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Models\Campus;
use App\Models\ContactMessage;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;
use UnitEnum;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = 'École';

    protected static ?string $modelLabel = 'message';

    protected static ?string $pluralModelLabel = 'messages';

    protected static ?int $navigationSort = 0;

    public static function getNavigationBadge(): ?string
    {
        $count = ContactMessage::where('status', ContactStatus::New)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Nouveaux messages';
    }

    /** Le message reçu s'affiche en lecture seule : seul son suivi peut changer. */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Suivi')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->label('Statut')
                        ->options(ContactStatus::class)
                        ->required(),
                    Select::make('handled_by')
                        ->label('Personne responsable')
                        ->options(fn (): array => self::handlers())
                        ->rule(fn () => Rule::in(array_keys(self::handlers()))),
                ]),
            Section::make('Message')
                ->description('L\'adresse e-mail du visiteur n\'a pas été vérifiée. Pour WhatsApp, rien ne prouve que le visiteur a envoyé son message.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('name')->label('Nom'),
                    TextEntry::make('email')->label('E-mail')->copyable(),
                    TextEntry::make('phone')->label('Téléphone')->placeholder('Non indiqué')->copyable(),
                    TextEntry::make('category')->label('Profil'),
                    TextEntry::make('campus.name')->label('Campus')->placeholder('Non indiqué'),
                    TextEntry::make('channel')->label('Moyen choisi'),
                    TextEntry::make('created_at')->label('Reçu le')->dateTime('d/m/Y H:i'),
                    TextEntry::make('notification')
                        ->label('E-mail d\'alerte')
                        ->state(fn (ContactMessage $record): string => self::notification($record)),
                    TextEntry::make('subject')->label('Objet')->columnSpanFull(),
                    TextEntry::make('message')
                        ->label('Message')
                        ->columnSpanFull()
                        // Texte échappé ; seuls les retours à la ligne sont conservés.
                        ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(nl2br(e($state), false)))
                        ->extraAttributes(['style' => 'overflow-wrap: anywhere']),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Reçu le')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('subject')->label('Objet')->searchable()->limit(50),
                TextColumn::make('campus.name')->label('Campus')->placeholder('–'),
                TextColumn::make('handler.name')->label('Responsable')->placeholder('–'),
                TextColumn::make('notification')
                    ->label('E-mail d\'alerte')
                    ->badge()
                    ->state(fn (ContactMessage $record): string => self::notification($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Envoyé' => 'success',
                        'Échec' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(ContactStatus::class),
                SelectFilter::make('category')->label('Profil')->options(ContactCategory::class),
                SelectFilter::make('campus_id')
                    ->label('Campus')
                    ->options(fn (): array => Campus::all()->pluck('name', 'id')->all()),
                SelectFilter::make('handled_by')->label('Responsable')->options(fn (): array => self::handlers()),
            ])
            ->recordActions([EditAction::make()->label('Ouvrir')]);
    }

    public static function notification(ContactMessage $message): string
    {
        return match (true) {
            $message->notified_at !== null => 'Envoyé',
            $message->notification_failed_at !== null => 'Échec',
            default => 'En attente',
        };
    }

    /** @return array<int, string> */
    private static function handlers(): array
    {
        return User::role([Role::Admin, Role::Secretary])->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function getRelations(): array
    {
        return [ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'edit' => EditContactMessage::route('/{record}/edit'),
        ];
    }
}
