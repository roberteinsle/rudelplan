<x-layout :title="__('admin.login.link_title')">
    <x-page-title :title="__('admin.confirm.title')"/>
    <form method="post" action="{{ route('admin.link', ['token' => $token]) }}" class="card flex flex-col gap-5">
        @csrf
        <p class="leading-relaxed">{{ __('admin.confirm.text') }}</p>
        <x-submit :busy="__('auth.checking')">{{ __('admin.confirm.button') }}</x-submit>
    </form>
</x-layout>
