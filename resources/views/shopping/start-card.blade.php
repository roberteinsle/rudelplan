<a href="{{ route('shopping.index', $trip) }}" class="card flex items-center gap-3 hover:bg-white/70">
    <span class="icon-tile"><x-symbol name="cart"/></span>
    <span class="flex-1">
        <span class="block font-semibold">{{ trans_choice('shopping.open', $open) }}</span>
        <span class="block text-sm text-muted">{{ __('shopping.open_details', ['mine' => $mine, 'unassigned' => $unassigned]) }}</span>
    </span>
    <x-symbol name="chevron-right" class="text-petrol"/>
</a>
