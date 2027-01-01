@props(['type' => 'status'])
{{-- Success fades away on its own (.flash-status), errors stay until someone closes them --}}
<div data-flash role="{{ $type === 'error' ? 'alert' : 'status' }}"
     @class(['z-20 flex items-center gap-3 rounded-2xl px-4 text-sm font-semibold text-white shadow-lg', 'sticky top-3 bg-debt py-1 pr-1' => $type === 'error', 'flash-status bg-petrol py-3' => $type !== 'error'])>
    <x-symbol :name="$type === 'error' ? 'alert' : 'success'" class="size-5"/>
    <span class="min-w-0 flex-1">{{ $slot }}</span>
    @if ($type === 'error')
        <button type="button" data-flash-close aria-label="{{ __('app.close') }}" class="on-petrol grid size-11 shrink-0 place-items-center rounded-full hover:bg-white/15"><x-symbol name="close" class="size-5"/></button>
    @endif
</div>
