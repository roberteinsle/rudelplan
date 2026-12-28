{{-- Button that opens a confirmation dialog. The dialog names the action and what gets lost. --}}
@props(['id', 'action', 'method' => 'DELETE', 'label', 'title', 'confirm' => null, 'variant' => 'plain', 'danger' => true])
<button type="button" data-dialog="{{ $id }}" @class(['button', 'button-'.$variant, 'text-debt' => $danger])>{{ $label }}</button>
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" class="m-auto max-h-[90dvh] w-[min(28rem,calc(100vw-2rem))] overflow-y-auto rounded-3xl bg-card p-5 text-left text-ink">
    <div class="flex items-start justify-between gap-3">
        <h2 id="{{ $id }}-title" class="pt-2 text-xl">{{ $title }}</h2>
        <form method="dialog"><button aria-label="{{ __('app.close') }}" class="grid size-11 place-items-center rounded-full hover:bg-soft"><x-symbol name="close"/></button></form>
    </div>
    <div class="mt-2 leading-relaxed">{{ $slot }}</div>
    <div class="mt-6 flex flex-wrap justify-end gap-2">
        <form method="dialog"><button class="button button-plain">{{ __('app.cancel') }}</button></form>
        <form method="post" action="{{ $action }}">
            @csrf
            @method($method)
            <x-submit :variant="$danger ? 'danger' : 'primary'" :busy="__('app.working')">{{ $confirm ?? $label }}</x-submit>
        </form>
    </div>
</dialog>
