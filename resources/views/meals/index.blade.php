@php($group = $me->adultsOfGroup())
<x-layout :title="__('meals.nav')" nav live>
    <x-page-title :title="__('meals.title')" :subtitle="__('meals.subtitle')"/>
    @include('meals.diets')

    @foreach ($plan as $date => $slots)
        @php($day = \Carbon\CarbonImmutable::parse($date))
        <section id="tag-{{ $date }}" @class(['card pb-2', 'ring-2 ring-petrol' => $date === $today])>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl">{{ $day->translatedFormat(__('app.date.weekday')) }}</h2>
                @if ($date === $today)
                    <span class="rounded-full bg-petrol px-3 py-1 text-xs font-bold text-white">{{ __('app.today') }}</span>
                @endif
            </div>
            <ul class="divided mt-1">
                @foreach ($slots as $slotValue => $meal)
                    @php($slot = \App\Enums\MealSlot::from($slotValue))
                    @php($url = route('meals.edit', [$trip, $date, $slot]))
                    <li class="flex items-center gap-3 py-2.5">
                        <a href="{{ $url }}" class="flex min-h-12 min-w-0 flex-1 items-center gap-3">
                            <span class="icon-tile"><x-symbol :name="$slot->icon()"/></span>
                            <span class="min-w-0">
                                <span class="block text-sm text-muted">{{ $slot->label() }}@if ($meal?->cooks->isNotEmpty()), {{ \App\Support\Names::join($meal->cooks->map->displayName()) }}@endif</span>
                                <span @class(['block font-semibold wrap-break-word', 'text-muted' => $meal?->dish === null])>{{ $meal?->dish ?? __($meal?->cooks->isNotEmpty() ? ($date < $today ? 'meals.what_was' : 'meals.dish_open') : 'meals.nobody') }}</span>
                            </span>
                        </a>
                        @if ($meal === null || $meal->cooks->isEmpty())
                            @if ($date >= $today)
                                <form method="post" action="{{ route('meals.claim', [$trip, $date, $slot]) }}" data-async>
                                    @csrf
                                    <button class="button button-secondary button-small" aria-label="{{ __($group->count() > 1 ? 'meals.claim_we_label' : 'meals.claim_i_label', ['meal' => $slot->label().', '.$day->translatedFormat(__('app.date.weekday'))]) }}">{{ __($group->count() > 1 ? 'meals.claim_we' : 'meals.claim_i') }}</button>
                                </form>
                            @endif
                        @elseif ($meal->dish === null)
                            <a href="{{ $url }}" class="button button-secondary button-small">{{ __('meals.add_dish') }}</a>
                        @else
                            <x-symbol name="chevron-right" class="text-petrol"/>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</x-layout>
