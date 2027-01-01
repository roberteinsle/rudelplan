<x-layout :title="__('invitation.confirm_title')">
    <x-page-title :title="__('invitation.confirm_title')"/>
    <form method="post" action="{{ route('invitation.confirm', $token) }}" class="card flex flex-col gap-5">
        @csrf
        <p class="leading-relaxed wrap-anywhere">{{ __('invitation.confirm_text', ['email' => $invitation->email]) }}</p>
        <x-submit :busy="__('app.sending')">{{ __('invitation.confirm') }}</x-submit>
    </form>
</x-layout>
