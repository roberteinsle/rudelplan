<x-layout :title="__('invite.invalid_title')">
    <x-page-title :title="__('invite.invalid_title')"/>
    <p class="card leading-relaxed">{{ __('invite.invalid_text') }}</p>
    @guest
        <a href="{{ route('login') }}" class="button button-secondary self-start">{{ __('start.login') }}</a>
    @else
        <a href="{{ route('trips.index') }}" class="button button-secondary self-start">{{ __('trips.all') }}</a>
    @endguest
</x-layout>
