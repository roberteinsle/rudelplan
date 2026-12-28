<x-layout :title="__('costs.edit')" nav :back="route('expenses.show', [$trip, $expense])" :back-label="$expense->title">
    <x-page-title :title="__('costs.edit')"/>
    <form method="post" action="{{ route('expenses.update', [$trip, $expense]) }}" class="card flex flex-col gap-5" novalidate>
        @csrf
        @method('PUT')
        @include('costs.form')
        <x-submit>{{ __('app.save') }}</x-submit>
    </form>
    <div class="text-center">
        <x-confirm id="delete-expense" :action="route('expenses.destroy', [$trip, $expense])" :label="__('costs.delete')" :title="__('costs.delete_title', ['title' => $expense->title])">{{ __('costs.delete_warning') }}</x-confirm>
    </div>
</x-layout>
