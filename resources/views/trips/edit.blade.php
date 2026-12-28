<x-layout :title="__('trips.edit')" nav :back="route('trips.more', $trip)" :back-label="__('app.nav.more')">
    <x-page-title :title="__('trips.edit')"/>
    <form method="post" action="{{ route('trips.update', $trip) }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        @method('PUT')
        @include('trips.form')
        <x-submit>{{ __('app.save') }}</x-submit>
    </form>
    <div class="text-center">
        <x-confirm id="delete-trip" :action="route('trips.destroy', $trip)" :label="__('trips.delete')" :title="__('trips.delete_title', ['name' => $trip->name])">{{ __('trips.delete_warning') }}</x-confirm>
    </div>
</x-layout>
