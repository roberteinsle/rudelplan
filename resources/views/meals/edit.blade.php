@php($cooks = array_map(intval(...), (array) old('cooks', $errors->any() ? [] : ($meal?->cooks->modelKeys() ?? []))))
<x-layout :title="$slot->label()" nav :back="route('meals.index', $trip).'#tag-'.$date->toDateString()" :back-label="__('meals.nav')">
    <x-page-title :title="$slot->label()" :subtitle="$date->translatedFormat(__('app.date.weekday'))"/>
    <form method="post" action="{{ route('meals.update', [$trip, $date->toDateString(), $slot]) }}" class="card flex flex-col gap-5">
        @csrf
        @method('PUT')
        <x-field name="dish" :label="__('meals.dish')" :hint="__('meals.dish_hint')" :value="$meal?->dish" optional maxlength="120" autocomplete="off"/>
        <fieldset>
            <legend class="font-semibold">{{ __('meals.cooks') }}</legend>
            <div class="divided">
                @foreach ($trip->activeMembers as $member)
                    @if (! $member->is_child || in_array($member->id, $cooks, true))
                        <label class="choice"><input type="checkbox" name="cooks[]" value="{{ $member->id }}" @checked(in_array($member->id, $cooks, true))>{{ $member->name }}@if ($member->is($me)) <span class="text-muted">({{ __('members.you') }})</span>@endif</label>
                    @endif
                @endforeach
            </div>
            <x-error name="cooks"/>
        </fieldset>
        <x-submit>{{ __('app.save') }}</x-submit>
    </form>
    @include('meals.diets')
</x-layout>
