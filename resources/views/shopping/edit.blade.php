<x-layout :title="$item->name" nav :back="route('shopping.index', $trip)" :back-label="__('shopping.nav')">
    <x-page-title :title="$item->name"/>
    <form method="post" action="{{ route('shopping.update', [$trip, $item]) }}" class="card flex flex-col gap-4" novalidate>
        @csrf
        @method('PUT')
        @include('shopping.form')
        <x-submit>{{ __('app.save') }}</x-submit>
    </form>
    <div class="text-center">
        <x-confirm id="delete-item" :action="route('shopping.destroy', [$trip, $item])" :label="__('shopping.delete')" :title="__('shopping.delete_title', ['name' => $item->name])">{{ __('shopping.delete_warning') }}</x-confirm>
    </div>
</x-layout>
