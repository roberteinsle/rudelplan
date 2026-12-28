@php($chosen = old('diet', $errors->any() ? [] : ($member->diet ?? [])))
@php($self = $member->is($me))
<x-layout :title="__('diet.title')" :nav="! $joining" :back="$joining ? null : route('meals.index', $trip)" :back-label="__('meals.nav')">
    <x-page-title :title="$self ? __('diet.title_self') : __('diet.title_other', ['name' => $member->name])"
                  :subtitle="$joining ? __('auth.step', ['step' => 2, 'of' => auth()->user()->email ? 2 : 3]) : null"/>
    <form method="post" action="{{ route('diet.update', [$trip, $member]) }}" class="card flex flex-col gap-5">
        @csrf
        @method('PUT')
        <p class="leading-relaxed text-muted">{{ __('diet.text') }}</p>
        <fieldset>
            <legend class="sr-only">{{ __('diet.title') }}</legend>
            <div class="divided -mt-2">
                @foreach (\App\Enums\DietOption::cases() as $option)
                    <label class="choice"><input type="checkbox" name="diet[]" value="{{ $option->value }}" @checked(in_array($option->value, (array) $chosen, true))>{{ $option->label() }}</label>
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
