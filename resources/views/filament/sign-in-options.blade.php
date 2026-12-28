@vite('resources/js/admin.js')
<div class="fi-sc fi-sc-has-gap fi-grid">
    @if (session('admin_link_sent'))
        <x-filament::callout color="success" icon="heroicon-o-envelope" :heading="__('admin.login.link_sent')" :description="__('admin.login.link_sent_text', ['minutes' => \App\Services\AdminAccountService::MINUTES])"/>
    @elseif (session('admin_link_invalid'))
        <x-filament::callout color="danger" icon="heroicon-o-exclamation-triangle" :heading="__('admin.login.link_invalid')" :description="__('admin.login.link_invalid_text')"/>
    @endif

    <div wire:ignore data-passkey-login data-url="{{ route('admin.passkey.login') }}" data-failed="{{ __('admin.passkeys.failed') }}" data-unsupported="{{ __('admin.passkeys.unsupported') }}">
        <x-filament::button type="button" size="lg" icon="heroicon-o-finger-print" style="width:100%" data-passkey-button :data-busy="__('admin.passkeys.busy')">{{ __('admin.login.passkey') }}</x-filament::button>
        <p role="alert" data-passkey-error class="fi-fo-field-wrp-error-message" hidden></p>
    </div>

    <x-filament::section compact :heading="__('admin.login.link_title')">
        <form method="post" action="{{ route('admin.link.send') }}" class="fi-sc fi-sc-has-gap fi-grid">
            @csrf
            <div class="fi-fo-field">
                <label for="admin-email" class="fi-fo-field-label-content">{{ __('admin.email') }}</label>
                <x-filament::input.wrapper :valid="! $errors->has('email')">
                    <x-filament::input id="admin-email" type="email" name="email" :value="old('email')" autocomplete="email" maxlength="255" required/>
                </x-filament::input.wrapper>
                @error('email')
                    <p class="fi-fo-field-wrp-error-message">{{ $message }}</p>
                @enderror
            </div>
            <x-filament::button type="submit" color="gray" style="width:100%">{{ __('admin.login.send_link') }}</x-filament::button>
        </form>
    </x-filament::section>
</div>
