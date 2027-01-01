<x-layout :title="__('invitation.confirmed_title')">
    <x-page-title :title="__('invitation.confirmed_title')"/>
    <p class="card leading-relaxed">{{ __('invitation.confirmed_text') }}</p>
    <a href="{{ route('start') }}" class="button button-secondary self-start">{{ __(auth()->check() ? 'trips.all' : 'invitation.to_start') }}</a>
</x-layout>
