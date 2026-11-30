<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Filament\Support\English;
use App\Models\Testimonial;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class TestimonialResource extends Resource
{
    use Translatable;

    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'témoignage';

    protected static ?string $pluralModelLabel = 'témoignages';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Textarea::make('quote')->label('Témoignage')->helperText('Obtenez l\'accord de la personne avant de publier son témoignage.')->required(English::required())->maxLength(600)->rows(4)->columnSpanFull(),
            TextInput::make('author_name')->label('Nom de l\'auteur')->required()->maxLength(100),
            TextInput::make('author_role')->label('Fonction')->maxLength(100),
            Toggle::make('is_published')->label('Publier sur le site')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('author_name')->label('Auteur'),
                TextColumn::make('quote')->label('Témoignage')->limit(70),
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
        return ['index' => ListTestimonials::route('/'), 'create' => CreateTestimonial::route('/create'), 'edit' => EditTestimonial::route('/{record}/edit')];
    }
}
