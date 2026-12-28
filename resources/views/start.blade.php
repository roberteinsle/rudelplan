@inject('site', 'App\Services\PublicSite')
<x-layout :title="__('seo.title')">
    <x-slot:head>
        @unless ($site->indexable())
            <meta name="robots" content="noindex">
        @endunless
        <meta name="description" content="{{ __('seo.description') }}">
        <link rel="canonical" href="{{ $site->url() }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ __('seo.title') }}">
        <meta property="og:description" content="{{ __('seo.description') }}">
        <meta property="og:url" content="{{ $site->url() }}">
        <meta property="og:locale" content="de_DE">
        <meta property="og:image" content="{{ $site->url('/og-image.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ __('seo.image_alt') }}">
        <meta name="twitter:card" content="summary_large_image">
        {{-- Data, not a script: the browser never runs it, so the Content-Security-Policy stays strict --}}
        <script type="application/ld+json">{!! $site->structuredData() !!}</script>
    </x-slot:head>

    <div class="flex flex-col gap-6 pt-6">
        <div class="px-1">
            <h1 class="text-4xl sm:text-5xl">{{ __('start.title') }}</h1>
            <p class="mt-3 text-lg text-muted">{{ __('start.tagline') }}</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('register') }}" class="button button-primary">{{ __('start.create') }}</a>
            <a href="{{ route('login') }}" class="button button-secondary">{{ __('start.login') }}</a>
        </div>

        <section class="card">
            <h2 class="text-xl">{{ __('start.features_title') }}</h2>
            <ul class="divided mt-2">
                @foreach (['utensils' => 'meals', 'cart' => 'shopping', 'wallet' => 'costs'] as $icon => $feature)
                    <li class="flex items-center gap-3 py-3">
                        <span class="icon-tile"><x-symbol :name="$icon"/></span>
                        <div>
                            <h3 class="font-sans font-semibold">{{ __("start.features.$feature.title") }}</h3>
                            <p class="text-sm text-muted">{{ __("start.features.$feature.text") }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <p class="px-1 text-sm text-muted">{{ __('start.invited') }}</p>
    </div>
</x-layout>
