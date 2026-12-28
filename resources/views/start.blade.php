<x-layout>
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
        <p class="px-1 text-sm"><a class="inline-flex min-h-11 items-center font-semibold text-petrol underline" href="{{ config('app.source_url') }}">{{ __('start.source') }}</a></p>
    </div>
</x-layout>
