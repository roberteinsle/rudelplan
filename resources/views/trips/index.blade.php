<x-layout :title="__('trips.title')">
    <x-page-title :title="__('trips.title')">
        @if ($mayCreate && $current->isNotEmpty())
            <a href="{{ route('trips.create') }}" class="button button-primary"><x-symbol name="plus" class="size-5"/>{{ __('trips.new_short') }}</a>
        @endif
    </x-page-title>

    @if ($current->isEmpty())
        <section class="card">
            <h2 class="text-xl">{{ __('trips.empty_title') }}</h2>
            <p class="mt-2 leading-relaxed text-muted">{{ __($mayCreate ? 'trips.empty_text' : 'trips.empty_text_guest') }}</p>
            @if ($mayCreate)
                <a href="{{ route('trips.create') }}" class="button button-primary mt-5">{{ __('trips.new') }}</a>
            @endif
        </section>
    @endif

    @foreach (['' => $current, __('trips.past') => $past] as $heading => $list)
        @if ($heading !== '' && $list->isNotEmpty())
            <h2 class="mt-4 px-1 text-xl">{{ $heading }}</h2>
        @endif
        @foreach ($list as $trip)
            <a href="{{ route('trips.show', $trip) }}" class="card flex items-center gap-3 hover:bg-white/70">
                <span class="min-w-0 flex-1">
                    <span class="block font-heading text-xl font-extrabold wrap-break-word">{{ $trip->name }}</span>
                    <span class="block text-muted">{{ \App\Support\LocalDate::range($trip->starts_on, $trip->ends_on) }}</span>
                    <span class="block text-sm text-muted">{{ trans_choice('trips.people', $trip->activeMembers->count()) }}</span>
                </span>
                <x-symbol name="chevron-right" class="text-petrol"/>
            </a>
        @endforeach
    @endforeach

    @if (! $mayCreate && $entry)
        <p class="px-1 text-sm">{{ __('trips.own') }} <a class="inline-flex min-h-11 items-center font-semibold text-petrol underline" href="{{ $entry['url'] }}">{{ $entry['label'] }}</a></p>
    @endif
</x-layout>
