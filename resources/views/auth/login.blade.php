<x-layout :title="__('auth.login_title')" :back="route('start')">
    <x-page-title :title="__('auth.login_title')" :subtitle="__('auth.login_text')"/>
    <form method="post" action="{{ route('login') }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        <x-field name="email" type="email" :label="__('auth.email')" autocomplete="email" maxlength="255" required/>
        <x-submit :busy="__('app.sending')">{{ __('auth.send_code') }}</x-submit>
    </form>
    @if ($entry)
        <p class="px-1 text-sm">{{ __('auth.no_account') }} <a class="inline-flex min-h-11 items-center font-semibold text-petrol underline" href="{{ $entry['url'] }}">{{ $entry['label'] }}</a></p>
    @endif
    <p class="px-1 text-sm text-muted">{{ __('auth.no_email') }}</p>
</x-layout>
