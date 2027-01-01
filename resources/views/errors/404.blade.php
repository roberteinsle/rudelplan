{{-- A small landing page: strangers get to know the app, members get back to their trips. The text for members is the
     same whether a trip never existed, was deleted or belongs to others. --}}
@php
    $who = auth()->check() ? 'member' : 'guest';
    $places = [
        ['left-[6%] bottom-8 md:left-[14%] md:bottom-24', 'left-0', 'fill-card'],
        ['left-1/2 -ml-9 bottom-48 md:left-[68%] md:-ml-11 md:bottom-14', 'left-1/2 max-w-none -translate-x-1/2', 'fill-sun'],
        ['right-[6%] bottom-8 md:right-[9%] md:bottom-44', 'right-0', 'fill-card'],
    ];
@endphp
<x-layout :title="__('errors.404.title')" landing overlay>
    <x-slot:head>
        <meta name="robots" content="noindex">
        @vite('resources/js/not-found.js')
    </x-slot:head>

    @guest
        <x-slot:menu>
            <a href="{{ route('login') }}" class="-mr-3 flex min-h-11 items-center rounded-full px-4 text-sm font-semibold hover:bg-white/10">{{ __('start.login') }}</a>
        </x-slot:menu>
    @endguest

    <section data-lost data-progress="{{ __('errors.404.progress') }}" class="on-petrol relative isolate flex min-h-svh flex-col items-center justify-center overflow-hidden bg-petrol px-4 pt-20 pb-84 text-center text-white md:pb-60">
        <x-forest class="absolute inset-x-0 bottom-0 -z-10 h-[30rem] w-full"/>
        <div class="lost-night -z-10"></div>
        <svg class="lost-stars absolute inset-x-0 top-0 -z-10 h-1/3 w-full fill-white/60 transition-opacity duration-1000" aria-hidden="true">
            @foreach ([[6, 30], [13, 62], [19, 22], [27, 48], [34, 16], [66, 20], [73, 52], [79, 28], [86, 66], [93, 36], [97, 14]] as [$x, $y])
                <circle cx="{{ $x }}%" cy="{{ $y }}%" r="{{ $loop->even ? 1.5 : 2.5 }}"/>
            @endforeach
        </svg>

        <div aria-hidden="true" class="lost-digits flex items-center font-heading leading-[0.95] font-extrabold tracking-tight select-none">
            <span>4</span>
            <svg viewBox="-60 -60 120 120" class="mx-[0.01em] size-[0.92em] overflow-visible">
                <g class="lost-rays stroke-sun" stroke-width="5" stroke-linecap="round">
                    @foreach (range(0, 330, 30) as $angle)
                        <path d="M0 -50V-56" transform="rotate({{ $angle }})"/>
                    @endforeach
                </g>
                <circle r="42" class="fill-sun"/>
                <g class="lost-moon-face fill-ink/15"><circle cx="-14" cy="-12" r="10"/><circle cx="15" cy="8" r="7"/><circle cx="-7" cy="20" r="5"/><circle cx="16" cy="-20" r="4"/></g>
            </svg>
            <span>4</span>
        </div>

        <div class="mt-2 grid max-w-xl">
            <div class="lost-message lost-message-lost">
                <h1 class="text-[2rem] leading-tight tracking-tight sm:text-5xl">{{ __('errors.404.lost.title') }}</h1>
                <p class="mt-3 text-balance text-white/85 sm:text-lg">{{ __("errors.404.lost.$who") }}</p>
            </div>
            <div class="lost-message lost-message-found">
                <h2 class="text-[2rem] leading-tight tracking-tight sm:text-5xl">{{ __('errors.404.found.title') }}</h2>
                <p class="mt-3 text-balance text-white/85 sm:text-lg">{{ __("errors.404.found.$who") }}</p>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
            @auth
                <a href="{{ route('trips.index') }}" class="button button-primary px-8 text-lg">{{ __('errors.404.trips') }}</a>
            @else
                @if ($entry = app(\App\Services\Registration::class)->entry())
                    <a href="{{ $entry['url'] }}" class="button button-primary px-8 text-lg">{{ $entry['label'] }}</a>
                @endif
                <a href="{{ route('trips.index') }}" class="button px-4 hover:bg-white/10">{{ __('errors.404.trips') }}</a>
            @endauth
        </div>
        <p class="lost-hint mt-4 text-sm text-pretty text-white/85 transition-opacity duration-700"><span data-hint>{{ __('errors.404.hint') }}</span></p>

        {{-- Where the three meet, arranged like the app icon --}}
        <div data-den aria-hidden="true" class="pointer-events-none invisible absolute bottom-12 left-1/2 h-30 w-60 -translate-x-1/2 md:h-38 md:w-72">
            <span class="absolute top-0 left-0 aspect-square w-[34%]"></span>
            <span class="absolute bottom-0 left-[28.5%] aspect-square w-[43%]"></span>
            <span class="absolute top-0 right-0 aspect-square w-[34%]"></span>
        </div>

        @foreach (__('errors.404.wolves') as $wolf)
            @php [$place, $side, $fill] = $places[$loop->index]; @endphp
            <div data-wolf @class(["lost-wolf absolute size-18 md:size-22 $place", 'z-10' => $loop->index === 1])>
                <button type="button" aria-label="{{ __('errors.404.eyes') }}" class="block size-full rounded-full">
                    <svg viewBox="-32 -33 64 64" class="size-full overflow-visible" aria-hidden="true">
                        <g class="head">
                            <path d="M-21 -27Q-22 -30 -19 -28L-8 -17Q0 -20 8 -17L19 -28Q22 -30 21 -27L22 -5L28 6Q22 13 12 15L6 24Q0 29 -6 24L-12 15Q-22 13 -28 6L-22 -5Z" class="{{ $fill }} stroke-ink" stroke-width="5" stroke-linejoin="round" paint-order="stroke"/>
                            <path d="M-4 18H4L0 22Z" class="fill-ink stroke-ink" stroke-width="3" stroke-linejoin="round"/>
                        </g>
                        <g class="eyes"><circle cx="-10.5" cy="0" r="3.4"/><circle cx="10.5" cy="0" r="3.4"/></g>
                    </svg>
                </button>
                <p class="lost-bubble {{ $side }}"><strong class="block text-petrol">{{ $wolf['name'] }}</strong>{{ $wolf['text'] }}</p>
            </div>
        @endforeach
    </section>

    @guest
        <section class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:py-28">
            <h2 class="text-3xl tracking-tight sm:text-4xl lg:text-5xl">{{ __('errors.404.pitch.title') }}</h2>
            <p class="mt-4 max-w-2xl text-lg text-pretty text-muted">{{ __('start.tagline') }}</p>
            <div class="mt-10 grid gap-4 md:grid-cols-3 lg:gap-6">
                @foreach (['meals' => 'kochplan', 'shopping' => 'einkauf', 'costs' => 'kosten'] as $feature => $image)
                    <article class="flex flex-col overflow-hidden rounded-[2rem] bg-card px-6 pt-8">
                        <h3 class="text-2xl">{{ __("start.features.$feature.title") }}</h3>
                        <p class="mt-2 mb-8 text-pretty text-muted">{{ __("start.features.$feature.text") }}</p>
                        <div class="mt-auto h-80"><x-phone :image="$image" :alt="__('start.features.'.$feature.'.alt')" class="mx-auto w-full max-w-64"/></div>
                    </article>
                @endforeach
            </div>
            <p class="mt-4 text-sm text-muted">{{ __('start.sample') }}</p>
            <a href="{{ route('start') }}" class="button button-secondary mt-8">{{ __('errors.404.pitch.more') }}</a>
        </section>
    @endguest

    <x-slot:footer>
        <footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-sm text-muted sm:px-6">
            <p>{{ config('app.name') }}</p>
            <x-legal-links/>
        </footer>
    </x-slot:footer>
</x-layout>
