<?php

namespace App\Filament\Pages;

use App\Support\Localization;
use App\Support\TranslationAudit;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Textes français à compléter pour ouvrir chaque page. */
class Translations extends Page
{
    private const LOCALE = 'fr';

    private const SECTIONS = [
        'home' => 'Accueil et textes communs',
        'academic-calendar' => 'Calendrier',
        'admissions' => 'Admissions',
        'news' => 'Actualités',
        'gallery' => 'Galerie',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $navigationLabel = 'Traductions';

    protected static ?string $title = 'Traductions en français';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.translations';

    public static function canAccess(): bool
    {
        return auth()->user()?->canManageContent() || auth()->user()?->canManageSchool();
    }

    /** @return array<int, array{title: string, status: string, color: string, items: array<int, array{label: string, url: ?string}>}> */
    public function getSections(): array
    {
        $audit = app(TranslationAudit::class);
        $localization = app(Localization::class);
        $isHomeReady = $audit->missing('home', self::LOCALE) === [];
        $sections = [];

        foreach (self::SECTIONS as $key => $title) {
            $missing = $audit->missing($key, self::LOCALE);
            $route = in_array($key, ['news', 'gallery'], true) ? $key.'.index' : $key;

            [$status, $color] = match (true) {
                $localization->isComplete($route, [], self::LOCALE) => [$missing === [] ? 'En ligne' : 'En ligne, à compléter', $missing === [] ? 'success' : 'warning'],
                $missing !== [] => ['À traduire', 'danger'],
                ! $isHomeReady => ['Prêt, en attente de l\'accueil', 'warning'],
                default => ['Aucun contenu à afficher', 'gray'],
            };

            $sections[] = [
                'title' => $title,
                'status' => $status,
                'color' => $color,
                'items' => array_map(fn (array $item): array => [
                    'label' => $item['label'],
                    'url' => $this->editUrl($item['record']),
                ], $missing),
            ];
        }

        return $sections;
    }

    /** Lien de modification, seulement si la personne a le droit de modifier ce contenu. */
    private function editUrl(Model $record): ?string
    {
        $resource = $record->exists ? Filament::getModelResource($record) : null;

        return $resource !== null && auth()->user()?->can('update', $record)
            ? $resource::getUrl('edit', ['record' => $record])
            : null;
    }
}
