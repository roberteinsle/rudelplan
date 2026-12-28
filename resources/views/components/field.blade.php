@props(['name', 'label', 'hint' => null, 'value' => null, 'optional' => false, 'type' => 'text'])
@php($describedBy = trim(($hint ? $name.'-hint ' : '').($errors->has($name) ? $name.'-error' : '')))
<div>
    <label for="{{ $name }}" class="mb-1.5 block font-semibold">{{ $label }}@if ($optional) <span class="font-normal text-muted">({{ __('app.optional') }})</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
           @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
           @error($name) aria-invalid="true" @enderror
           {{ $attributes->class('input') }}>
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1.5 text-sm text-muted">{{ $hint }}</p>
    @endif
    <x-error :name="$name"/>
</div>
