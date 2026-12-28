@inject('site', 'App\Services\PublicSite')
<x-layout :title="$page->kind->title()">
    <x-slot:head>
        @unless ($site->indexable())
            <meta name="robots" content="noindex">
        @endunless
        <meta name="description" content="{{ __('legal.'.$page->kind->value.'.description', ['app' => config('app.name')]) }}">
        <link rel="canonical" href="{{ $site->url('/'.$page->kind->value) }}">
    </x-slot:head>

    <x-page-title :title="$page->kind->title()"/>
    <div class="card prose">{{ $body }}</div>
</x-layout>
