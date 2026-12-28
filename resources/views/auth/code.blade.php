<x-layout :title="__('auth.code_title')" :back="auth()->check() ? route('account.show') : route($isNew ? 'register' : 'login')" :back-label="__('auth.other_email')">
    <x-page-title :title="__('auth.code_title')" :subtitle="$isNew ? __('auth.step', ['step' => 2, 'of' => 3]) : null"/>
    <form method="post" action="{{ $action }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        {{-- The same text for known and unknown addresses --}}
        <p class="leading-relaxed">{{ __(auth()->check() || $isNew ? 'auth.code_text_new' : 'auth.code_text', ['email' => $email, 'minutes' => \App\Services\LoginCodeService::MINUTES]) }}</p>
        <x-field name="code" :label="__('auth.code')" inputmode="numeric" autocomplete="one-time-code" maxlength="20" class="max-w-48 text-center text-2xl tracking-widest" required autofocus/>
        <x-submit :busy="__('auth.checking')">{{ __('auth.confirm') }}</x-submit>
    </form>
    <form method="post" action="{{ $resend }}">
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <x-submit variant="plain" :busy="__('app.sending')">{{ __('auth.resend') }}</x-submit>
    </form>
</x-layout>
