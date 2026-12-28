<x-layout :title="__('members.title')" nav :back="route('trips.more', $trip)" :back-label="__('app.nav.more')">
    <x-page-title :title="__('members.title')" :subtitle="trans_choice('trips.people', $trip->activeMembers->count())"/>

    @if ($me->is_organizer)
        <section class="card">
            <h2 class="text-xl">{{ __('invite.title') }}</h2>
            @if ($trip->invite_enabled)
                <p class="mt-1 text-muted">{{ __('invite.text') }}</p>
                @php($message = __('invite.message', ['trip' => $trip->name, 'url' => $trip->inviteUrl()]))
                <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                    <a href="https://wa.me/?text={{ rawurlencode($message) }}" target="_blank" rel="noopener noreferrer" class="button button-primary"><x-symbol name="chat" class="size-5"/>{{ __('invite.whatsapp') }}</a>
                    <button type="button" data-copy="invite-url" data-copied="{{ __('invite.copied') }}" class="button button-secondary"><x-symbol name="copy" class="size-5"/><span data-label>{{ __('invite.copy') }}</span></button>
                    <a href="mailto:?subject={{ rawurlencode(__('invite.mail_subject', ['trip' => $trip->name])) }}&amp;body={{ rawurlencode($message) }}" class="button button-secondary"><x-symbol name="mail" class="size-5"/>{{ __('invite.email') }}</a>
                </div>
                <label for="invite-url" class="mt-4 block text-sm font-semibold">{{ __('invite.link') }}</label>
                <input id="invite-url" type="text" readonly value="{{ $trip->inviteUrl() }}" class="input mt-1.5">
                <div class="mt-2 flex flex-wrap">
                    <x-confirm id="renew-link" :action="route('invite.renew', $trip)" method="POST" :label="__('invite.renew')" :title="__('invite.renew_title')">{{ __('invite.renew_warning') }}</x-confirm>
                    <form method="post" action="{{ route('invite.toggle', $trip) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="enabled" value="0">
                        <x-submit variant="plain">{{ __('invite.disable') }}</x-submit>
                    </form>
                </div>
            @else
                <p class="mt-1 text-muted">{{ __('invite.is_disabled') }}</p>
                <form method="post" action="{{ route('invite.toggle', $trip) }}" class="mt-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="enabled" value="1">
                    <x-submit>{{ __('invite.enable') }}</x-submit>
                </form>
            @endif
        </section>

        <section class="card">
            <h2 class="text-xl">{{ __('members.add_title') }}</h2>
            <p class="mt-1 text-muted">{{ __('members.add_text') }}</p>
            <form method="post" action="{{ route('members.store', $trip) }}" class="mt-4 flex flex-col gap-4" novalidate>
                @csrf
                <x-field name="adults" :label="__('members.adults')" :placeholder="__('members.adults_example')" autocomplete="off" maxlength="500" required/>
                <x-field name="children" :label="__('members.children')" :hint="__('members.children_hint')" optional autocomplete="off" maxlength="500"/>
                <x-submit variant="secondary">{{ __('members.add') }}</x-submit>
            </form>
        </section>
    @endif

    @foreach ($groups as $group)
        <section class="card py-3">
            @if ($group->count() > 1)
                <h2 class="pt-1 text-lg">{{ \App\Support\Names::join($group->where('is_child', false)->pluck('name')) }}</h2>
            @endif
            <ul class="divided">
                @foreach ($group as $member)
                    @include('members.row')
                @endforeach
            </ul>
        </section>
    @endforeach

    @unless ($me->is_organizer)
        <section class="card">
            <h2 class="text-xl">{{ __('members.children_title') }}</h2>
            <form method="post" action="{{ route('members.children', $trip) }}" class="mt-3 flex flex-col gap-4" novalidate>
                @csrf
                <x-field name="children" :label="__('members.children')" :hint="__('members.children_hint')" autocomplete="off" maxlength="500" required/>
                <x-submit variant="secondary">{{ __('members.add') }}</x-submit>
            </form>
        </section>
    @endunless

    @if ($former->isNotEmpty())
        <section class="card">
            <h2 class="text-xl">{{ __('members.former_title') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('members.former_text') }}</p>
            <ul class="divided">
                @foreach ($former as $member)
                    @include('members.row')
                @endforeach
            </ul>
        </section>
    @endif
</x-layout>
