<x-layout :title="$trip->name" nav live>
    <x-page-title :title="$trip->name" :subtitle="collect([\App\Support\LocalDate::range($trip->starts_on, $trip->ends_on), $trip->location])->filter()->join(', ')"/>

    @if ($trip->activeMembers->count() === 1 && $me->is_organizer)
        <section class="card">
            <h2 class="text-xl">{{ __('trips.alone_title') }}</h2>
            <p class="mt-2 leading-relaxed text-muted">{{ __('trips.alone_text') }}</p>
            <a href="{{ route('members.index', $trip) }}" class="button button-primary mt-4">{{ __('trips.invite') }}</a>
        </section>
    @endif

    @foreach ($cards as $card)
        {{ $card }}
    @endforeach

    <section class="card">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-xl">{{ trans_choice('trips.people', $trip->activeMembers->count()) }}</h2>
            <a href="{{ route('members.index', $trip) }}" class="button button-plain button-small -mr-3">{{ __('trips.to_group') }}</a>
        </div>
        <p class="mt-1 text-muted">{{ $trip->groups()->map(fn ($group) => \App\Support\Names::join($group->pluck('name')))->join(' · ') }}</p>
    </section>

    @if ($activities->isNotEmpty())
        <section class="card">
            <h2 class="text-xl">{{ __('activity.title') }}</h2>
            <ul class="divided mt-1">
                @foreach ($activities as $activity)
                    <li class="flex items-center gap-3 py-3">
                        <span class="initials" aria-hidden="true">{{ $activity->member?->initials() ?? '–' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold wrap-break-word">{{ __('activity.types.'.$activity->type, ['name' => $activity->member->name ?? __('activity.someone'), 'subject' => $activity->subject]) }}</p>
                            <p class="text-sm text-muted">{{ \App\Support\LocalDate::local($activity->created_at)->translatedFormat(__('app.date.time')) }}</p>
                        </div>
                        @if (in_array($activity->id, $newIds, true))
                            <span class="shrink-0 rounded-full bg-petrol px-2.5 py-1 text-xs font-bold text-white">{{ __('activity.new') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout>
