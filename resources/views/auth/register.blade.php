<x-layout :title="__('auth.register_title')" :back="route('start')">
    <x-page-title :title="__('auth.register_title')" :subtitle="__('auth.step', ['step' => 1, 'of' => 3])"/>
    <form method="post" action="{{ route('register') }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        <x-field name="name" :label="__('auth.name')" :hint="__('auth.name_hint')" autocomplete="given-name" maxlength="60" required/>
        <x-field name="email" type="email" :label="__('auth.email')" :hint="__('auth.email_hint')" autocomplete="email" maxlength="255" required/>
        <x-submit :busy="__('app.sending')">{{ __('auth.send_code') }}</x-submit>
    </form>
    <p class="px-1 text-sm">{{ __('auth.have_account') }} <a class="inline-flex min-h-11 items-center font-semibold text-petrol underline" href="{{ route('login') }}">{{ __('start.login') }}</a></p>
</x-layout>
