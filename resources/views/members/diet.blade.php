@php($self = $member->is($me))
@php($who = $self ? 'self' : 'other')
@php($saved = array_column($member->dietOptions(), 'value'))
@php($chosen = (array) old('diet', $errors->any() ? [] : $saved))
@php($style = old('diet_style', $errors->any() ? '' : (\App\Enums\DietOption::styleOf($member->dietOptions())->value ?? '')))
<x-layout :title="__('diet.title')" :nav="! $joining" :back="$joining ? null : route('meals.index', $trip)" :back-label="__('meals.nav')">
    <x-page-title :title="$self ? __('diet.title_self') : __('diet.title_other', ['name' => $member->name])"
                  :subtitle="$joining ? __('auth.step', ['step' => 2, 'of' => auth()->user()->email ? 2 : 3]) : null"/>
    <form method="post" action="{{ route('diet.update', [$trip, $member]) }}" class="card flex flex-col gap-5">
        @csrf
        @method('PUT')
        <p class="leading-relaxed text-muted">{{ __('diet.text') }}</p>
        <fieldset>
            <legend class="font-semibold">{{ __('diet.style_'.$who, ['name' => $member->name]) }}</legend>
            <div class="divided mt-1">
                @foreach (['', ...array_column(\App\Enums\DietOption::styles(), 'value')] as $value)
                    <x-diet-choice type="radio" name="diet_style" :value="$value" :text="__('diet.styles.'.($value ?: 'all'))" :checked="(string) $style === $value"/>
                @endforeach
            </div>
            <x-error name="diet_style"/>
        </fieldset>
        <fieldset aria-describedby="diet-hint">
            <legend class="font-semibold">{{ __('diet.exclusions_'.$who, ['name' => $member->name]) }}</legend>
            <p id="diet-hint" class="mt-1 text-sm text-muted">{{ __('diet.exclusions_hint') }}</p>
            <div class="divided mt-1">
                @foreach (\App\Enums\DietOption::exclusions() as $option)
                    <x-diet-choice type="checkbox" name="diet[]" :value="$option->value" :text="__('diet.exclusions.'.$option->value)" :checked="in_array($option->value, $chosen, true)"/>
                @endforeach
            </div>
            <x-error name="diet.*"/>
        </fieldset>
        <x-field name="diet_note" :label="__('diet.note')" :hint="__('diet.note_hint')" :value="$member->diet_note" optional maxlength="200" autocomplete="off"/>
        <x-submit>{{ __($joining ? 'app.save_next' : 'app.save') }}</x-submit>
        @if ($joining)
            <a href="{{ route('invite.finish', $trip) }}" class="button button-plain">{{ __('app.skip_step') }}</a>
        @endif
    </form>
</x-layout>
