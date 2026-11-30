@props(['campuses', 'campus', 'route'])
{{-- Le nom du campus est aussi affiché s'il n'y a pas de choix mais que ce n'est pas le campus principal. --}}
@if ($campuses->count() > 1)
    <nav class="campus-selector" aria-label="Campus">
        @foreach ($campuses as $item)
            <a href="{{ lroute($route, ['campus' => $item->slug]) }}" @class(['active' => $item->is($campus)]) @if ($item->is($campus)) aria-current="page" @endif>{{ $item->name }}</a>
        @endforeach
    </nav>
@elseif ($campus && ! $campus->is_primary)
    <p class="campus-selector">{{ $campus->name }}</p>
@endif
