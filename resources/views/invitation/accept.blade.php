<x-layout :title="__('invitation.accept_title')">
    <x-page-title :title="__('invitation.accept_title')" :subtitle="$user ? null : __('invitation.accept_text')"/>
    <form method="post" action="{{ route('invitation.show', $token) }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        @if ($user)
            <p class="leading-relaxed">{{ __('invitation.accept_member', ['name' => $user->name]) }}</p>
        @else
            <x-field name="name" :label="__('auth.name')" :hint="__('auth.name_hint')" :value="$invitation->first_name" autocomplete="given-name" maxlength="60" required/>
            <p class="leading-relaxed wrap-anywhere">{{ __('invitation.accept_account', ['email' => $invitation->email]) }}</p>
        @endif
        <x-submit :busy="__('app.working')">{{ __('invitation.accept') }}</x-submit>
    </form>
</x-layout>
