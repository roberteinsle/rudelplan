@php
    use App\Support\Money;
    $balance = $overview->balanceOf($me->id);
    // Own payments first
    $transfers = collect($overview->transfers)->sortBy(fn ($transfer) => in_array($me->id, [$transfer['from'], $transfer['to']], true) ? 0 : 1);
@endphp
<x-layout :title="__('costs.nav')" nav live>
    <x-page-title :title="__('costs.title')" :subtitle="__('costs.subtitle')">
        <a href="{{ route('expenses.create', $trip) }}" class="button button-primary shrink-0"><x-symbol name="plus" class="size-5"/>{{ __('costs.add_short') }}</a>
    </x-page-title>

    @if ($expenses->isEmpty())
        <section class="card">
            <h2 class="text-xl">{{ __('costs.empty_title') }}</h2>
            <p class="mt-2 leading-relaxed text-muted">{{ __('costs.empty_text') }}</p>
        </section>
    @else
        <section class="card">
            <h2 class="font-sans text-base font-normal text-muted">{{ __($balance === 0 ? 'costs.your_balance' : ($balance > 0 ? 'costs.you_get' : 'costs.you_owe')) }}</h2>
            <p @class(['font-heading text-4xl font-extrabold', 'text-credit' => $balance > 0, 'text-debt' => $balance < 0])>{{ $balance === 0 ? __('costs.even') : Money::format(abs($balance)) }}</p>
            <dl class="mt-4 flex gap-8 border-t border-line pt-3">
                <div><dt class="text-sm text-muted">{{ __('costs.total') }}</dt><dd class="font-semibold">{{ Money::format($overview->total) }}</dd></div>
                <div><dt class="text-sm text-muted">{{ __('costs.share') }}</dt><dd class="font-semibold">{{ Money::format($overview->shareOf($me->id)) }}</dd></div>
            </dl>
            <p class="mt-3 text-sm text-muted">{{ trans_choice('costs.split_info', count($overview->shares)) }}</p>
        </section>

        <section class="card pb-2">
            <h2 class="text-xl">{{ __('costs.transfers') }}</h2>
            @if ($transfers->isEmpty())
                <p class="mt-1 pb-3 text-muted">{{ __('costs.all_even') }}</p>
            @endif
            <ul class="divided mt-1">
                @foreach ($transfers as $transfer)
                    @php($from = $people[$transfer['from']])
                    @php($to = $people[$transfer['to']])
                    <li class="flex flex-wrap items-center gap-x-3 gap-y-1 py-3">
                        <p class="min-w-0 flex-1 basis-28 wrap-break-word">{{ match (true) {
                            $from->is($me) => __('costs.i_pay', ['to' => $to->displayName()]),
                            $to->is($me) => __('costs.pays_me', ['from' => $from->displayName()]),
                            default => __('costs.pays', ['from' => $from->displayName(), 'to' => $to->displayName()]),
                        } }}</p>
                        <p @class(['font-semibold', 'text-debt' => $from->is($me), 'text-credit' => $to->is($me)])>{{ Money::format($transfer['amount']) }}</p>
                        @if (\App\Policies\SettlementPolicy::involves($me, $from->id, $to->id))
                            <form method="post" action="{{ route('settlements.store', $trip) }}">
                                @csrf
                                @foreach ($transfer as $key => $value)
                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                @endforeach
                                <button class="button button-secondary button-small" aria-label="{{ __('costs.settle_label', ['from' => $from->name, 'to' => $to->name]) }}">{{ __('costs.settle') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card pb-2">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-xl">{{ __('costs.expenses') }}</h2>
                <p class="text-sm text-muted">{{ trans_choice('costs.count', $expenses->count()) }}</p>
            </div>
            <ul class="divided mt-1">
                @foreach ($expenses as $expense)
                    <li>
                        <a href="{{ route('expenses.show', [$trip, $expense]) }}" class="flex min-h-14 items-center gap-3 py-2.5">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold wrap-break-word">{{ $expense->title }}</span>
                                <span class="block text-sm text-muted">{{ $expense->payer->displayName() }}, {{ $expense->spent_on->translatedFormat(__('app.date.day_month')) }}</span>
                            </span>
                            <span class="font-semibold whitespace-nowrap">{{ Money::format($expense->amount_cents) }}</span>
                            <x-symbol name="chevron-right" class="size-5 text-petrol"/>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($settlements->isNotEmpty())
        <section class="card pb-2">
            <h2 class="text-xl">{{ __('costs.settlements') }}</h2>
            <ul class="divided mt-1">
                @foreach ($settlements as $settlement)
                    <li class="flex flex-wrap items-center gap-x-3 py-2">
                        <p class="min-w-0 flex-1 basis-40 wrap-break-word">{{ __('costs.paid', ['from' => $settlement->from->displayName(), 'to' => $settlement->to->displayName()]) }}</p>
                        <p class="font-semibold">{{ Money::format($settlement->amount_cents) }}</p>
                        @if (Gate::forUser($me)->allows('delete', $settlement))
                            <form method="post" action="{{ route('settlements.destroy', [$trip, $settlement]) }}">
                                @csrf
                                @method('DELETE')
                                <x-submit variant="plain" class="button-small -mr-3" :busy="__('app.working')">{{ __('app.undo') }}</x-submit>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout>
