{{-- Texte saisi dans l'administration. Le français est utilisé par le sélecteur de langue de l'accueil (jusqu'au lot 6). --}}
@props(['values' => [], 'tag' => 'span'])
@php($current = $values[app()->getLocale()] ?? null)
@if (filled($current))
<{{ $tag }} {{ $attributes }}@if (filled($values['fr'] ?? null)) data-text-en="{{ $values['en'] ?? $current }}" data-text-fr="{{ $values['fr'] }}"@endif>{{ $current }}</{{ $tag }}>
@endif
