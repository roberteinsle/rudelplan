@php($selected = old('member', $free->isEmpty() ? 'neu' : null))
<x-layout :title="$trip->name">
    <x-page-title :title="$trip->name" :subtitle="collect([\App\Support\LocalDate::range($trip->starts_on, $trip->ends_on), $trip->location])->filter()->join(', ')"/>
    <p class="px-1 leading-relaxed">{{ __('invite.intro', ['name' => $trip->organizer()?->name, 'people' => trans_choice('trips.people', $trip->activeMembers->count())]) }}</p>

    <form method="post" action="{{ route('invite.join', $token) }}" class="card group flex flex-col gap-5" novalidate>
        @csrf
        <div>
            {{-- The last step asks for the e-mail address, so it drops out for those who have one --}}
            <p class="text-sm text-muted">{{ __('auth.step', ['step' => 1, 'of' => auth()->user()?->email ? 2 : 3]) }}</p>
            <h2 class="text-xl">{{ __('invite.who') }}</h2>
        </div>
        @if ($free->isEmpty())
            <input type="hidden" name="member" value="neu">
        @else
            <fieldset @error('member') aria-describedby="member-error" @enderror>
                <legend class="sr-only">{{ __('invite.who') }}</legend>
                <div class="divided -mt-3">
                    @foreach ($free as $person)
                        <label class="choice"><input type="radio" name="member" value="{{ $person->id }}" @checked($selected === (string) $person->id)><span class="font-semibold">{{ $person->name }}</span></label>
                    @endforeach
                    <label class="choice"><input type="radio" name="member" value="neu" id="member-neu" @checked($selected === 'neu')><span>{{ __('invite.not_listed') }}</span></label>
                </div>
                <x-error name="member"/>
            </fieldset>
        @endif

        <div @class(['flex-col gap-5', 'flex' => $free->isEmpty(), 'hidden group-has-[#member-neu:checked]:flex' => $free->isNotEmpty()])>
            <x-field name="name" :label="__('auth.name')" :hint="__('auth.name_hint')" :value="auth()->user()?->name" autocomplete="given-name" maxlength="60"/>
            <x-select name="with" :label="__('members.with')">
                <option value="">{{ __('members.alone') }}</option>
                @foreach ($trip->groups() as $group)
                    <option value="{{ $group[0]->id }}" @selected(old('with') === (string) $group[0]->id)>{{ __('members.with_group', ['names' => \App\Support\Names::join($group->pluck('name'))]) }}</option>
                @endforeach
            </x-select>
        </div>

        <x-submit :busy="__('app.working')">{{ __('invite.join') }}</x-submit>
        <p class="text-sm text-muted">{{ __('invite.privacy') }}</p>
    </form>

    @guest
        <p class="px-1 text-sm">{{ __('invite.known') }} <a class="inline-flex min-h-11 items-center font-semibold text-petrol underline" href="{{ route('login') }}">{{ __('start.login') }}</a></p>
    @endguest
</x-layout>
