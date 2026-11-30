<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($entries as $entry)
    <url>
        <loc>{{ $entry['url'] }}</loc>
@if ($entry['updatedAt'])
        <lastmod>{{ $entry['updatedAt']->toAtomString() }}</lastmod>
@endif
@foreach ($entry['alternates'] as $locale => $url)
        <xhtml:link rel="alternate" hreflang="{{ $locale }}" href="{{ $url }}"/>
@endforeach
@if ($entry['alternates'])
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $entry['alternates'][App\Support\Localization::DEFAULT] }}"/>
@endif
    </url>
@endforeach
</urlset>
