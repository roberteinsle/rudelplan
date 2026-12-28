@props(['name', 'label', 'hint' => null, 'optional' => false])
<div>
    <label for="{{ $name }}" class="mb-1.5 block font-semibold">{{ $label }}@if ($optional) <span class="font-normal text-muted">({{ __('app.optional') }})</span>@endif</label>
    <select id="{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes->class('input') }}>{{ $slot }}</select>
    @if ($hint)
        <p class="mt-1.5 text-sm text-muted">{{ $hint }}</p>
    @endif
    <x-error :name="$name"/>
</div>
