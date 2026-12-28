<x-layout :title="__('costs.add')" nav :back="route('costs.index', $trip)" :back-label="__('costs.nav')">
    <x-page-title :title="__('costs.add')"/>
    <form method="post" action="{{ route('expenses.store', $trip) }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        @include('costs.form')
        <x-submit>{{ __('costs.save_new') }}</x-submit>
    </form>
</x-layout>
