@props(['name', 'label', 'value' => null])
<div>
    <label for="{{ $name }}" class="mb-1.5 block font-semibold">{{ $label }}</label>
    <textarea id="{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes->class('input') }}>{{ old($name, $value) }}</textarea>
    <x-error :name="$name"/>
</div>
