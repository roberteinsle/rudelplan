@php($mealId = (int) old('meal_id', $item->meal_id ?? session('last_meal')))
<div class="grid gap-4 grid-cols-2 sm:grid-cols-[2fr_1fr]">
    <x-field name="name" :label="__('shopping.name')" :value="$item->name ?? null" maxlength="80" autocomplete="off" required :autofocus="(bool) session('focus_add')"/>
    <x-field name="quantity" :label="__('shopping.quantity')" :value="$item->quantity ?? null" optional maxlength="40" autocomplete="off"/>
</div>
@if ($meals->isNotEmpty())
    <x-select name="meal_id" :label="__('shopping.for')">
        <option value="">{{ __('shopping.general') }}</option>
        @foreach ($meals as $meal)
            <option value="{{ $meal->id }}" @selected($meal->id === $mealId)>{{ $meal->dish }} ({{ $meal->title() }})</option>
        @endforeach
    </x-select>
@endif
