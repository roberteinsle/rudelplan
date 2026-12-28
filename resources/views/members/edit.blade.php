@php($gate = Gate::forUser($me))
<x-layout :title="$member->name" nav :back="route('members.index', $trip)" :back-label="__('members.title')">
    <x-page-title :title="$member->name"/>
    <form method="post" action="{{ route('members.update', [$trip, $member]) }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        @method('PUT')
        <x-field name="name" :label="__('account.name')" :value="$member->name" maxlength="60" autocomplete="off" required/>

        @if ($member->removed_at === null)
            <x-select name="with" :label="__('members.with')">
                <option value="">{{ __('members.alone') }}</option>
                @foreach ($trip->groups() as $group)
                    @php($others = $group->reject(fn ($other) => $other->is($member))->values())
                    @if ($others->isNotEmpty())
                        <option value="{{ $others[0]->id }}" @selected((int) old('with', $member->party_id !== null && $others[0]->party_id === $member->party_id ? $others[0]->id : 0) === $others[0]->id)>{{ __('members.with_group', ['names' => \App\Support\Names::join($others->pluck('name'))]) }}</option>
                    @endif
                @endforeach
            </x-select>
        @endif

        @if ($member->is_child || $member->removed_at !== null)
            <fieldset>
                <legend class="mb-1 font-semibold">{{ __('members.costs') }}</legend>
                @foreach (['0' => 'members.pays_not', '1' => 'members.pays'] as $value => $label)
                    <label class="choice"><input type="radio" name="shares_costs" value="{{ $value }}" @checked((string) old('shares_costs', (int) $member->shares_costs) === (string) $value)>{{ __($label) }}</label>
                @endforeach
                <p class="mt-1 text-sm text-muted">{{ __('members.costs_hint') }}</p>
            </fieldset>
        @endif
        <x-submit>{{ __('app.save') }}</x-submit>
    </form>

    @if ($gate->allows('updateDiet', $member))
        <a href="{{ route('diet.edit', [$trip, $member]) }}" class="card row-link"><span class="icon-tile"><x-symbol name="leaf"/></span><span class="flex-1">{{ __('diet.title') }}</span><x-symbol name="chevron-right" class="text-petrol"/></a>
    @endif

    @if ($gate->allows('releaseAccess', $member))
        <section class="card">
            <h2 class="text-xl">{{ __('members.release_heading') }}</h2>
            <p class="mt-1 mb-3 text-muted">{{ __('members.release_text', ['name' => $member->name]) }}</p>
            <x-confirm id="release" :action="route('members.release', [$trip, $member])" method="POST" variant="secondary" :danger="false" :label="__('members.release')" :title="__('members.release_title', ['name' => $member->name])">{{ __('members.release_warning') }}</x-confirm>
        </section>
    @endif

    @if ($gate->allows('remove', $member))
        <div class="text-center">
            <x-confirm id="remove" :action="route('members.destroy', [$trip, $member])" :label="__('members.remove')" :title="__('members.remove_title', ['name' => $member->name])">{{ __('members.remove_warning') }}</x-confirm>
        </div>
    @endif
</x-layout>
