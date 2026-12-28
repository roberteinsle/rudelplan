@props(['name'])
@error($name)
    <p id="{{ $name }}-error" class="mt-1.5 flex items-start gap-1.5 text-sm font-semibold text-debt"><x-symbol name="alert" class="size-5"/>{{ $message }}</p>
@enderror
