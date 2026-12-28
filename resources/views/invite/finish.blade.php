<x-layout :title="__('invite.finish_title')">
    <x-page-title :title="__('invite.finish_title')" :subtitle="__('auth.step', ['step' => 3, 'of' => 3])"/>
    <form method="post" action="{{ route('account.email') }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        <p class="leading-relaxed">{{ __('invite.finish_text') }}</p>
        <x-field name="email" type="email" :label="__('auth.email')" optional autocomplete="email" maxlength="255"/>
        <x-submit :busy="__('app.sending')">{{ __('auth.send_code') }}</x-submit>
        <a href="{{ route('trips.show', $trip) }}" class="button button-plain">{{ __('invite.finish_skip') }}</a>
    </form>
</x-layout>
