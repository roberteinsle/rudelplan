@props(['type' => 'status'])
<div data-flash role="{{ $type === 'error' ? 'alert' : 'status' }}"
     @class(['sticky top-3 z-20 flex items-center gap-3 rounded-2xl px-4 py-3 text-sm font-semibold text-white shadow-lg', 'bg-debt' => $type === 'error', 'bg-petrol' => $type !== 'error'])>
    <x-symbol :name="$type === 'error' ? 'alert' : 'success'" class="size-5"/>
    <span>{{ $slot }}</span>
</div>
