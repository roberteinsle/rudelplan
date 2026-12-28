<a href="{{ route('costs.index', $trip) }}" class="card flex items-center gap-3 hover:bg-white/70">
    <span class="icon-tile"><x-symbol name="wallet"/></span>
    <span class="flex-1">
        <span class="block text-sm text-muted">{{ __($balance === 0 ? 'costs.nav' : ($balance > 0 ? 'costs.you_get' : 'costs.you_owe')) }}</span>
        <span @class(['block font-semibold', 'text-credit' => $balance > 0, 'text-debt' => $balance < 0])>{{ $balance === 0 ? __('costs.even') : \App\Support\Money::format(abs($balance)) }}</span>
    </span>
    <x-symbol name="chevron-right" class="text-petrol"/>
</a>
