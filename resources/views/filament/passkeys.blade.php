@vite('resources/js/admin.js')
<div class="fi-sc fi-sc-has-gap fi-grid">
    @forelse ($passkeys as $passkey)
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem" wire:key="passkey-{{ $passkey->id }}">
            <div style="min-width:0;overflow-wrap:anywhere">
                <strong>{{ $passkey->name }}</strong><br>
                <small>{{ $passkey->last_used_at ? __('admin.passkeys.used', ['date' => \App\Support\LocalDate::local($passkey->last_used_at)->format('d.m.Y H:i')]) : __('admin.passkeys.unused') }}</small>
            </div>
            {{ ($this->deletePasskeyAction)(['passkey' => $passkey->id]) }}
        </div>
    @empty
        <p>{{ __('admin.passkeys.empty') }}</p>
    @endforelse

    <form wire:ignore data-passkey-register data-url="{{ route('admin.passkey.register') }}" data-failed="{{ __('admin.passkeys.add_failed') }}" data-unsupported="{{ __('admin.passkeys.unsupported') }}" class="fi-sc fi-sc-has-gap fi-grid" style="max-width:28rem">
        <div class="fi-fo-field">
            <label for="passkey-name" class="fi-fo-field-label-content">{{ __('admin.passkeys.name') }}</label>
            <x-filament::input.wrapper>
                <x-filament::input id="passkey-name" name="name" maxlength="60" required :placeholder="__('admin.passkeys.name_example')"/>
            </x-filament::input.wrapper>
        </div>
        <div><x-filament::button type="submit" icon="heroicon-o-finger-print" data-passkey-button :data-busy="__('admin.passkeys.busy')">{{ __('admin.passkeys.add') }}</x-filament::button></div>
        <p role="alert" data-passkey-error class="fi-fo-field-wrp-error-message" hidden></p>
    </form>
</div>
