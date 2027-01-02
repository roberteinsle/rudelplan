@props(['title' => null, 'back' => null, 'backLabel' => null, 'nav' => false, 'live' => false, 'head' => null, 'landing' => false, 'overlay' => false, 'menu' => null, 'footer' => null])
@inject('modules', 'App\Modules\TripModuleRegistry')
@php
    $tabs = [];
    if ($nav) {
        $tabs[] = ['route' => 'trips.show', 'icon' => 'house', 'label' => __('app.nav.start'), 'active' => request()->routeIs('trips.show')];
        foreach ($modules->all() as $module) {
            $tabs[] = ['route' => $module->route(), 'icon' => $module->icon(), 'label' => $module->label(), 'active' => request()->routeIs(Str::before($module->route(), '.').'.*', ...($module->route() === 'costs.index' ? ['expenses.*'] : []))];
        }
        $tabs[] = ['route' => 'trips.more', 'icon' => 'menu', 'label' => __('app.nav.more'), 'active' => request()->routeIs('trips.more', 'trips.edit', 'members.*', 'diet.*')];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f5c5c">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    {{-- Private by default: only the start page and the legal pages bring their own head and may be listed --}}
    @if ($head)
        {{ $head }}
    @else
        <meta name="robots" content="noindex">
    @endif
    <link rel="icon" href="/favicon.svg?v=3" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-background font-sans text-ink antialiased">
    <a href="#inhalt" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-card focus:p-3">{{ __('app.skip') }}</a>

    {{-- "overlay" lays the header over the first section, which then brings its own petrol background --}}
    <div @class(['on-petrol text-white' => $landing, 'bg-petrol' => $landing && ! $overlay, 'absolute inset-x-0 top-0 z-20' => $overlay])>
    <header @class(['mx-auto flex items-center justify-between gap-3 px-4 pt-[max(0.75rem,env(safe-area-inset-top))]', 'max-w-2xl' => ! $landing, 'max-w-6xl sm:px-6' => $landing])>
        <a href="{{ route('start') }}" class="flex min-h-11 items-center gap-2 font-heading font-extrabold">
            <img src="/favicon.svg?v=3" alt="" width="36" height="36" class="size-9">
            {{ config('app.name') }}
        </a>
        {{ $menu }}
        @auth
            <a href="{{ route('account.show') }}" @class(['-mr-2 flex min-h-11 items-center gap-2 rounded-full px-3 text-sm font-semibold', 'text-petrol hover:bg-soft' => ! $landing, 'hover:bg-white/10' => $landing])>
                <x-symbol name="user" class="size-5"/>{{ __('account.title') }}
            </a>
        @endauth
    </header>
    </div>

    @if ($tabs)
        <nav aria-label="{{ __('app.nav.label') }}"
             class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-card pb-[env(safe-area-inset-bottom)] md:static md:mx-auto md:mt-3 md:max-w-2xl md:rounded-full md:border-0 md:pb-0">
            <ul class="mx-auto flex max-w-2xl">
                @foreach ($tabs as $tab)
                    <li class="flex-1">
                        <a href="{{ route($tab['route'], $trip) }}" @if ($tab['active']) aria-current="page" @endif
                           class="group flex min-h-16 flex-col items-center justify-center gap-0.5 text-xs text-muted aria-[current=page]:font-bold aria-[current=page]:text-petrol md:min-h-14">
                            <span class="rounded-full px-4 py-0.5 group-hover:bg-soft group-aria-[current=page]:bg-soft"><x-symbol :name="$tab['icon']"/></span>
                            {{ $tab['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    <main id="inhalt" @if ($live) data-live @endif @class(['mx-auto flex max-w-2xl flex-col gap-4 px-4 pt-4' => ! $landing, 'pb-28 md:pb-12' => $tabs, 'pb-12' => ! $tabs && ! $landing])>
        @if ($back)
            <a href="{{ $back }}" class="-mb-2 -ml-1 inline-flex min-h-11 items-center gap-1 self-start text-sm font-semibold text-petrol">
                <x-symbol name="chevron-left" class="size-5"/>{{ $backLabel ?? __('app.back') }}
            </a>
        @endif

        @if (session('error'))
            <x-flash type="error">{{ session('error') }}</x-flash>
        @elseif (session('status'))
            <x-flash>{{ session('status') }}</x-flash>
        @endif

        {{ $slot }}

        @unless ($landing)
            <x-legal-links class="mt-4 px-1 text-sm text-muted"/>
        @endunless
    </main>

    {{ $footer }}

    <div id="announcer" role="status" class="sr-only"></div>
    <template id="offline-message">
        <x-flash type="error">
            {{ __('app.offline') }}
            <x-slot:action><button type="button" data-retry class="on-petrol -ml-3 flex min-h-11 items-center rounded-full px-3 underline hover:bg-white/15">{{ __('app.retry') }}</button></x-slot:action>
        </x-flash>
    </template>
    <div class="page-progress" aria-hidden="true"></div>
</body>
</html>
