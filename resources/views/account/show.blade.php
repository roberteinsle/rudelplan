<x-layout :title="__('account.title')" :back="route('trips.index')" :back-label="__('trips.title')">
    <x-page-title :title="__('account.title')" :subtitle="$user->email ?? $user->name"/>

    <section class="card">
        <h2 class="text-xl">{{ __('auth.email') }}</h2>
        @if ($user->email)
            <p class="mt-2">{{ __('account.email_known', ['email' => $user->email]) }}</p>
        @else
            <p class="mt-2">{{ __('account.email_missing') }}</p>
            <form method="post" action="{{ route('account.email') }}" class="mt-4 flex flex-col gap-4" novalidate>
                @csrf
                <x-field name="email" type="email" :label="__('auth.email')" autocomplete="email" maxlength="255" required/>
                <x-submit :busy="__('app.sending')">{{ __('auth.send_code') }}</x-submit>
            </form>
        @endif
    </section>

    <form method="post" action="{{ route('account.update') }}" class="card flex flex-col gap-4" novalidate>
        @csrf
        @method('PUT')
        <x-field name="name" :label="__('account.name')" :hint="__('account.name_hint')" :value="$user->name" autocomplete="given-name" maxlength="60" required/>
        <x-submit variant="secondary">{{ __('app.save') }}</x-submit>
    </form>

    @if ($isAdmin)
        <section class="card flex flex-col gap-4">
            <div>
                <h2 class="text-xl">{{ __('account.admin') }}</h2>
                <p class="mt-2">{{ __('account.admin_text') }}</p>
            </div>
            <a href="{{ route('filament.admin.pages.dashboard') }}" class="button button-secondary">{{ __('account.admin_open') }}</a>
        </section>
    @endif

    <section class="card divided">
        <div class="pb-2">
            @if ($user->email)
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <x-submit variant="plain" :busy="__('app.working')">{{ __('account.logout') }}</x-submit>
                </form>
            @else
                <x-confirm id="logout" :action="route('logout')" method="POST" :label="__('account.logout')" :title="__('account.logout_title')">{{ __('account.logout_warning') }}</x-confirm>
            @endif
        </div>
        <div class="pt-2">
            @if ($organized->isEmpty())
                <x-confirm id="delete-account" :action="route('account.destroy')" :label="__('account.delete')" :title="__('account.delete_title')">{{ __('account.delete_warning') }}</x-confirm>
            @else
                <p class="px-1 py-2 text-sm text-muted">{{ __('account.delete_hint', ['trips' => $organized->pluck('name')->join(', ', ' '.__('app.and').' ')]) }}</p>
            @endif
        </div>
    </section>
</x-layout>
