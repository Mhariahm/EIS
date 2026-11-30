{{-- Texte saisi dans l'administration, dans la langue affichée. Absent, il n'est jamais remplacé par une autre langue. --}}
@props(['values' => [], 'tag' => 'span'])
@php($current = $values[app()->getLocale()] ?? null)
@if (filled($current))
<{{ $tag }} {{ $attributes }}>{{ $current }}</{{ $tag }}>
@endif
