@inject('site', 'App\Support\Site')
<x-layout :title="$page->text('title').' - '.$site->name()" :description="$page->text('title').' - '.$site->name()">
    <x-page-header :title="$page->text('title')" subtitle="" :breadcrumb="$page->text('title')" />

    <article class="news-article">
        {{-- Texte nettoyé par App\Support\ArticleHtml. --}}
        <div class="news-article-body">{!! $page->safeHtml('body') !!}</div>
    </article>

    <x-slot:footer>
        <x-site-footer />
    </x-slot:footer>
</x-layout>
