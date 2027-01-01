@if ($sent)
    <x-layout :title="__('invitation.sent_title')">
        <x-page-title :title="__('invitation.sent_title')"/>
        <p class="card leading-relaxed">{{ __('invitation.sent_text') }}</p>
        <a href="{{ route('start') }}" class="button button-secondary self-start">{{ __($user ? 'trips.all' : 'invitation.to_start') }}</a>
    </x-layout>
@else
    <x-layout :title="__('invitation.title')" :back="route('start')">
        <x-page-title :title="__('invitation.title')" :subtitle="__($user ? 'invitation.text_member' : 'invitation.text')"/>
        <form method="post" action="{{ route('invitation.request') }}" class="card flex flex-col gap-5" novalidate>
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="first_name" :label="__('invitation.first_name')" :value="$user?->name" autocomplete="given-name" maxlength="60" required/>
                <x-field name="last_name" :label="__('invitation.last_name')" autocomplete="family-name" maxlength="60" required/>
            </div>
            <x-field name="email" type="email" :label="__('auth.email')" :hint="__('invitation.email_hint')" :value="$user?->email" autocomplete="email" maxlength="255" required/>
            <x-field name="phone" type="tel" :label="__('invitation.phone')" :hint="__('invitation.phone_hint')" optional autocomplete="tel" maxlength="40"/>
            <x-textarea name="message" :label="$operator ? __('invitation.message', ['name' => $operator]) : __('invitation.message_neutral')" rows="3" maxlength="1000" required/>
            {{-- For spam programs, people never see it --}}
            <div class="hidden" aria-hidden="true">
                <label for="homepage">{{ __('invitation.honeypot') }}</label>
                <input id="homepage" name="homepage" type="text" tabindex="-1" autocomplete="off">
            </div>
            <x-submit :busy="__('app.sending')">{{ __('invitation.send') }}</x-submit>
            <p class="text-sm text-muted">{{ __('invitation.privacy', ['days' => \App\Services\InvitationService::KEEP_DAYS, 'confirm' => \App\Services\InvitationService::DAYS]) }}</p>
        </form>
        @guest
            <p class="px-1 text-sm">{{ __('auth.have_account') }} <a class="inline-flex min-h-11 items-center font-semibold text-petrol underline" href="{{ route('login') }}">{{ __('start.login') }}</a></p>
            <p class="px-1 text-sm text-muted">{{ __('invitation.trip_link') }}</p>
        @endguest
    </x-layout>
@endif
