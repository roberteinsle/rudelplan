@inject('site', 'App\Services\PublicSite')
@inject('registration', 'App\Services\Registration')
@php
    $mode = $registration->mode()->value;
    $entry = $registration->entry();
    // While nobody new gets in, hosting it yourself is the only way
    $main = $entry ?? ['url' => '#loslegen', 'label' => __('start.ways.host.title')];
@endphp
<x-layout :title="__('seo.title')" landing>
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

    <x-slot:menu>
        <nav aria-label="{{ __('start.menu.label') }}" class="hidden md:block">
            <ul class="flex gap-2 text-sm font-semibold">
                @foreach (['funktionen' => 'features', 'ablauf' => 'steps', 'loslegen' => 'ways', 'fragen' => 'questions'] as $anchor => $label)
                    <li><a href="#{{ $anchor }}" class="flex min-h-11 items-center rounded-full px-4 hover:bg-white/10">{{ __("start.menu.$label") }}</a></li>
                @endforeach
            </ul>
        </nav>
        <a href="{{ route('login') }}" class="-mr-3 flex min-h-11 items-center rounded-full px-4 text-sm font-semibold hover:bg-white/10">{{ __('start.login') }}</a>
    </x-slot:menu>

    <div data-landing>
        <section class="on-petrol overflow-hidden bg-petrol text-white">
            <div class="mx-auto grid max-w-6xl gap-12 px-4 pt-10 sm:px-6 lg:grid-cols-[1.1fr_1fr] lg:gap-8 lg:pt-16">
                <div class="lg:pt-14 lg:pb-20">
                    <h1 class="text-[2.5rem] leading-[1.05] tracking-tight sm:text-6xl">{{ __('start.title') }}</h1>
                    <p class="mt-5 max-w-lg text-lg text-pretty text-white/85 sm:text-xl">{{ __('start.tagline') }}</p>
                    <div class="mt-8 flex flex-wrap items-center gap-2">
                        <a href="{{ $main['url'] }}" class="button button-primary px-8 text-lg">{{ $main['label'] }}</a>
                        <a href="#ablauf" class="button px-4 hover:bg-white/10">{{ __('start.how') }}</a>
                    </div>
                    <ul class="mt-8 flex flex-col gap-2 text-white/85">
                        @foreach (__('start.facts') as $fact)
                            <li class="flex items-center gap-2"><x-symbol name="check" class="size-5 text-sun"/>{{ $fact }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="relative mx-auto h-96 w-full max-w-md sm:h-[28rem] lg:h-auto lg:min-h-[35rem]">
                    <x-phone image="kosten" alt="" eager class="absolute top-16 right-0 w-56 sm:w-64 lg:w-72"/>
                    <x-phone image="reise" :alt="__('start.hero_alt')" eager class="absolute top-0 left-0 w-60 sm:w-72 lg:w-80"/>
                </div>
            </div>
        </section>

        <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-20 sm:px-6 lg:grid-cols-[1.3fr_1fr] lg:gap-20 lg:py-32">
            <p data-reveal class="font-heading text-[1.75rem] leading-tight font-extrabold tracking-tight text-balance sm:text-4xl lg:text-5xl lg:leading-[1.15]">
                @foreach (__('start.problem.statement') as $line)
                    <span class="block">
                        @foreach (explode(' ', $line) as $word)
                            <span data-word>{{ $word }}</span>
                        @endforeach
                    </span>
                @endforeach
            </p>
            <ul aria-label="{{ __('start.problem.label') }}" class="flex flex-col gap-3">
                @foreach (__('start.problem.messages') as $message)
                    <li @class(['max-w-[85%] rounded-3xl bg-card px-5 py-3', 'self-end rounded-br-md' => $loop->even, 'self-start rounded-bl-md' => $loop->odd])>
                        <span class="block text-sm font-semibold text-petrol">{{ $message['name'] }}</span>
                        {{ $message['text'] }}
                    </li>
                @endforeach
            </ul>
        </section>

        <section id="funktionen" class="mx-auto max-w-6xl px-4 pb-20 sm:px-6 lg:pb-32">
            <h2 class="max-w-2xl text-3xl tracking-tight sm:text-4xl lg:text-5xl">{{ __('start.features_title') }}</h2>

            <div class="mt-10 grid gap-4 lg:grid-cols-2 lg:gap-6">
                <article class="grid gap-10 overflow-hidden rounded-[2rem] bg-card px-6 pt-8 sm:px-10 sm:pt-12 lg:col-span-2 lg:grid-cols-2">
                    <div class="lg:self-center lg:pb-12">
                        <h3 class="text-2xl sm:text-3xl">{{ __('start.features.meals.title') }}</h3>
                        <p class="mt-2 text-lg text-muted">{{ __('start.features.meals.text') }}</p>
                        <ul class="mt-6 flex max-w-md flex-col gap-4">
                            @foreach (__('start.features.meals.points') as $point)
                                <li class="flex gap-3"><x-symbol name="check" class="mt-0.5 size-5 text-petrol"/><span class="text-pretty">{{ $point }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="h-96 sm:h-[34rem]"><x-phone image="kochplan" :alt="__('start.features.meals.alt')" class="mx-auto w-full max-w-80"/></div>
                </article>

                @foreach (['shopping' => 'einkauf', 'costs' => 'kosten'] as $feature => $image)
                    <article class="overflow-hidden rounded-[2rem] bg-card px-6 pt-8 sm:px-10 sm:pt-12">
                        <h3 class="text-2xl sm:text-3xl">{{ __("start.features.$feature.title") }}</h3>
                        <p class="mt-2 text-lg text-muted">{{ __("start.features.$feature.text") }}</p>
                        <p class="mt-4 max-w-md text-pretty">{{ __("start.features.$feature.detail") }}</p>
                        <div class="mt-10 h-96"><x-phone :image="$image" :alt="__('start.features.'.$feature.'.alt')" class="mx-auto w-full max-w-80"/></div>
                    </article>
                @endforeach
            </div>
            <p class="mt-4 text-sm text-muted">{{ __('start.sample') }}</p>
        </section>

        <section id="ablauf" class="bg-card">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:py-28">
                <h2 class="max-w-2xl text-3xl tracking-tight sm:text-4xl lg:text-5xl">{{ __('start.steps.title') }}</h2>
                <ol class="mt-12 grid gap-10 md:grid-cols-3">
                    @foreach (__('start.steps.items') as $step)
                        <li>
                            <span aria-hidden="true" class="grid size-12 place-items-center rounded-full bg-petrol font-heading text-xl font-extrabold text-white">{{ $loop->iteration }}</span>
                            <h3 class="mt-5 text-xl">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-pretty text-muted">{{ $step['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="mx-auto grid max-w-6xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-[1fr_1.3fr] lg:gap-20 lg:py-28">
            <h2 class="text-3xl tracking-tight sm:text-4xl lg:text-5xl">{{ __('start.uses.title') }}</h2>
            <ul class="flex flex-col gap-8">
                @foreach (__('start.uses.items') as $use)
                    <li>
                        <h3 class="text-xl">{{ $use['title'] }}</h3>
                        <p class="mt-2 max-w-xl text-pretty text-muted">{{ $use['text'] }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        <section id="loslegen" class="mx-auto max-w-6xl px-4 pb-20 sm:px-6 lg:pb-32">
            <h2 class="max-w-2xl text-3xl tracking-tight sm:text-4xl lg:text-5xl">{{ __($entry ? 'start.ways.title' : 'start.ways.title_host') }}</h2>
            <div @class(['mt-10 grid gap-4 lg:gap-6', 'md:grid-cols-2' => $entry])>
                @if ($entry)
                    <article class="flex flex-col items-start rounded-[2rem] bg-card px-6 py-8 sm:px-10 sm:py-10">
                        <h3 class="text-2xl sm:text-3xl">{{ $entry['label'] }}</h3>
                        <p class="mt-3 mb-8 max-w-md text-lg text-pretty text-muted">{{ __("start.ways.$mode.text") }}</p>
                        <a href="{{ $entry['url'] }}" class="button button-primary mt-auto">{{ __("start.ways.$mode.button") }}</a>
                    </article>
                @endif
                <article class="flex flex-col items-start rounded-[2rem] bg-card px-6 py-8 sm:px-10 sm:py-10">
                    <h3 class="text-2xl sm:text-3xl">{{ __('start.ways.host.title') }}</h3>
                    <p class="mt-3 mb-8 max-w-md text-lg text-pretty text-muted">{{ __('start.ways.host.text') }}</p>
                    <div class="mt-auto flex flex-wrap gap-2">
                        @if ($guide = $registration->guideUrl())
                            <a href="{{ $guide }}" class="button button-secondary">{{ __('start.ways.host.guide') }}</a>
                        @endif
                        <a href="{{ config('app.manual_url') }}" class="button button-secondary">{{ __('start.ways.host.manual') }}</a>
                        <a href="{{ config('app.source_url') }}" class="button button-plain">{{ __('start.ways.host.source') }}</a>
                    </div>
                </article>
            </div>
        </section>

        <section id="fragen" class="mx-auto max-w-3xl px-4 pb-20 sm:px-6 lg:pb-32">
            <h2 class="text-3xl tracking-tight sm:text-4xl lg:text-5xl">{{ __('start.faq.title') }}</h2>
            <div class="divided mt-8 rounded-[2rem] bg-card px-6 py-2 sm:px-8">
                @foreach ($site->questions() as $item)
                    <details class="question" @if ($loop->first) open @endif>
                        <summary>
                            <h3 class="font-sans text-lg font-semibold">{{ $item['question'] }}</h3>
                            <x-symbol name="plus" class="size-5 text-petrol"/>
                        </summary>
                        <p class="max-w-2xl pb-5 text-pretty text-muted">{{ $item['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <section class="on-petrol overflow-hidden bg-petrol text-white">
            <div class="mx-auto flex max-w-6xl flex-col items-center px-4 pt-20 text-center sm:px-6 lg:pt-28">
                <h2 class="max-w-3xl text-4xl tracking-tight sm:text-5xl lg:text-6xl">{{ __('start.closing.title') }}</h2>
                <p class="mt-4 text-lg text-pretty text-white/85">{{ __("start.closing.text.$mode") }}</p>
                <a href="{{ $main['url'] }}" class="button button-primary mt-8 px-8 text-lg">{{ $main['label'] }}</a>
                <p class="mt-6 text-sm text-pretty text-white/85">{{ __('start.invited') }}</p>
                <x-wolves class="mt-14 w-full max-w-md"/>
            </div>
        </section>
    </div>

    <x-slot:footer>
        <footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-sm text-muted sm:px-6">
            <p>{{ config('app.name') }}</p>
            <x-legal-links/>
        </footer>
    </x-slot:footer>
</x-layout>
