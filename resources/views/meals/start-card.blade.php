<section class="rounded-3xl bg-petrol p-5 text-white">
    <h2 class="text-xl">{{ $date === \App\Support\LocalDate::today() ? __('meals.today') : __('meals.on_day', ['day' => \Carbon\CarbonImmutable::parse($date)->translatedFormat(__('app.date.weekday'))]) }}</h2>
    <dl class="mt-2 flex flex-col gap-2">
        @foreach ($meals as $slot => $meal)
            <div>
                <dt class="text-sm">{{ \App\Enums\MealSlot::from($slot)->label() }}@if ($meal?->cooks->isNotEmpty()), {{ \App\Support\Names::join($meal->cooks->pluck('name')) }}@endif</dt>
                <dd class="text-lg font-semibold wrap-break-word">{{ $meal?->dish ?? __($meal?->cooks->isNotEmpty() ? 'meals.dish_open' : 'meals.nobody') }}</dd>
            </div>
        @endforeach
    </dl>
    <a href="{{ route('meals.index', $trip) }}" class="button button-primary mt-4">{{ $open > 0 ? trans_choice('meals.open', $open) : __('meals.to_plan') }}</a>
</section>
