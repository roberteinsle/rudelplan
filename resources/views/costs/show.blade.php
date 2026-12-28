@php($share = $sharing->isEmpty() ? 0 : (int) round($expense->amount_cents / $sharing->count()))
<x-layout :title="$expense->title" nav :back="route('costs.index', $trip)" :back-label="__('costs.nav')">
    <x-page-title :title="$expense->title" :subtitle="$expense->spent_on->translatedFormat(__('app.date.weekday'))">
        @if (Gate::forUser($me)->allows('update', $expense))
            <a href="{{ route('expenses.edit', [$trip, $expense]) }}" class="button button-secondary shrink-0"><x-symbol name="pencil" class="size-5"/>{{ __('app.edit') }}</a>
        @endif
    </x-page-title>
    <section class="card">
        <p class="font-heading text-4xl font-extrabold">{{ \App\Support\Money::format($expense->amount_cents) }}</p>
        <p class="mt-1 text-muted">{{ __('costs.paid_by_name', ['name' => $expense->payer->displayName()]) }}</p>
    </section>
    <section class="card">
        <h2 class="text-xl">{{ trans_choice('costs.split_title', $sharing->count()) }}</h2>
        <p class="mt-1">{{ __('costs.split_each', ['amount' => \App\Support\Money::format($share)]) }}</p>
        <p class="mt-1 text-muted">{{ \App\Support\Names::join($sharing->map->displayName()) }}</p>
    </section>
</x-layout>
