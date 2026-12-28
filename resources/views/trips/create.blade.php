<x-layout :title="__('trips.new')" :back="route('trips.index')" :back-label="__('trips.title')">
    <x-page-title :title="__('trips.new')" :subtitle="auth()->user()->members()->doesntExist() ? __('auth.step', ['step' => 3, 'of' => 3]) : null"/>
    <form method="post" action="{{ route('trips.store') }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        @include('trips.form')
        <x-submit>{{ __('trips.create') }}</x-submit>
    </form>
</x-layout>
