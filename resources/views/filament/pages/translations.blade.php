<x-filament-panels::page>
    <p>
        Une page française s'ouvre quand tous ses textes sont traduits. L'accueil et les textes communs doivent être complets
        pour ouvrir les autres pages. Chaque article, album ou page légale s'ouvre ensuite séparément.
        Cette vérification ne remplace pas une relecture.
    </p>

    @foreach ($this->getSections() as $section)
        <x-filament::section :collapsible="count($section['items']) > 0" :collapsed="count($section['items']) > 10">
            <x-slot name="heading">
                {{ $section['title'] }}
                @if ($section['items'])
                    ({{ count($section['items']) }})
                @endif
            </x-slot>
            <x-slot name="afterHeader">
                <x-filament::badge :color="$section['color']">{{ $section['status'] }}</x-filament::badge>
            </x-slot>

            @if ($section['items'])
                <ul style="list-style: disc; padding-left: 1.25rem">
                    @foreach ($section['items'] as $item)
                        <li style="margin-bottom: .25rem">
                            @if ($item['url'])
                                <x-filament::link :href="$item['url']">{{ $item['label'] }}</x-filament::link>
                            @else
                                {{ $item['label'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p>Aucun texte manquant.</p>
            @endif
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
