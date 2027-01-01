<x-layout :title="__('invitation.'.$prefix.'_title')">
    <x-page-title :title="__('invitation.'.$prefix.'_title')"/>
    <p class="card leading-relaxed">{{ __('invitation.'.$prefix.'_text') }}</p>
    @if ($prefix === 'confirm_invalid')
        <a href="{{ route('invitation.request') }}" class="button button-secondary self-start">{{ __('invitation.request') }}</a>
    @elseif (auth()->guest())
        <a href="{{ route('login') }}" class="button button-secondary self-start">{{ __('start.login') }}</a>
    @else
        <a href="{{ route('trips.index') }}" class="button button-secondary self-start">{{ __('trips.all') }}</a>
    @endif
</x-layout>
