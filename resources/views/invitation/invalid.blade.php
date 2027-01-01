<x-layout :title="__('invitation.invalid_title')">
    <x-page-title :title="__('invitation.invalid_title')"/>
    <p class="card leading-relaxed">{{ __('invitation.invalid_text') }}</p>
    @guest
        <a href="{{ route('login') }}" class="button button-secondary self-start">{{ __('start.login') }}</a>
    @else
        <a href="{{ route('trips.index') }}" class="button button-secondary self-start">{{ __('trips.all') }}</a>
    @endguest
</x-layout>
