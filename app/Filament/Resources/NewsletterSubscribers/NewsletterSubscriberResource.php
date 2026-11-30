<?php

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Lecture seule : une personne ne peut être inscrite que par elle-même. */
class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $modelLabel = 'abonné';

    protected static ?string $pluralModelLabel = 'abonnés';

    protected static ?string $navigationLabel = 'Newsletter';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('locale')->label('Langue'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->state(fn (NewsletterSubscriber $record): string => match (true) {
                        $record->isActive() => 'Abonné',
                        $record->unsubscribed_at !== null => 'Désinscrit',
                        default => 'À confirmer',
                    })
                    ->color(fn (string $state): string => $state === 'Abonné' ? 'success' : 'gray'),
                TextColumn::make('confirmed_at')->label('Confirmé le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListNewsletterSubscribers::route('/')];
    }
}
