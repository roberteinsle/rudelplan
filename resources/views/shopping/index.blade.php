<x-layout :title="__('shopping.nav')" nav live>
    <x-page-title :title="__('shopping.title')" :subtitle="__('shopping.subtitle')"/>

    <form method="post" action="{{ route('shopping.store', $trip) }}" class="card flex flex-col gap-4" data-async novalidate>
        @csrf
        @include('shopping.form')
        <x-submit><x-slot:icon><x-symbol name="plus" class="size-5"/></x-slot:icon>{{ __('shopping.add') }}</x-submit>
    </form>

    @forelse ($groups as $items)
        @php($meal = $items[0]->meal)
        <section class="card pb-2">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="min-w-0 text-xl wrap-break-word">{{ $meal ? ($meal->dish ?? $meal->title()) : __('shopping.general') }}</h2>
                <p class="shrink-0 text-sm text-muted">{{ __('shopping.progress', ['done' => $items->whereNotNull('done_at')->count(), 'all' => $items->count()]) }}</p>
            </div>
            @if ($meal?->dish)
                <p class="text-sm text-muted">{{ $meal->title() }}</p>
            @endif
            <ul class="divided mt-1">
                @foreach ($items as $item)
                    @php($done = $item->done_at !== null)
                    <li class="flex items-center gap-2 py-1.5">
                        <form method="post" action="{{ route('shopping.done', [$trip, $item]) }}" data-async>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="done" value="{{ $done ? 0 : 1 }}">
                            <button id="done-{{ $item->id }}" role="checkbox" aria-checked="{{ $done ? 'true' : 'false' }}" aria-label="{{ $item->name }}" class="-ml-2 grid size-12 place-items-center">
                                <span @class(['grid size-7 place-items-center rounded-lg border-2', 'border-petrol bg-petrol text-white' => $done, 'border-ink' => ! $done])>@if ($done)<x-symbol name="check" class="size-5"/>@endif</span>
                            </button>
                        </form>
                        <a href="{{ route('shopping.edit', [$trip, $item]) }}" class="flex min-h-12 min-w-0 flex-1 flex-col justify-center">
                            <span @class(['font-semibold wrap-break-word', 'text-muted line-through' => $done])>{{ $item->name }}</span>
                            @if ($item->quantity)
                                <span class="text-sm text-muted">{{ $item->quantity }}</span>
                            @endif
                        </a>
                        @if ($item->assignee === null)
                            @unless ($done)
                                <form method="post" action="{{ route('shopping.assign', [$trip, $item]) }}" data-async>
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="assigned" value="1">
                                    <button id="assign-{{ $item->id }}" class="button button-secondary button-small" aria-label="{{ __('shopping.assign_label', ['name' => $item->name]) }}">{{ __('shopping.assign') }}</button>
                                </form>
                            @endunless
                        @elseif ($item->assignee->is($me) && ! $done)
                            <form method="post" action="{{ route('shopping.assign', [$trip, $item]) }}" data-async>
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="assigned" value="0">
                                <button id="assign-{{ $item->id }}" class="button button-small bg-soft text-petrol" aria-label="{{ __('shopping.unassign_label', ['name' => $item->name]) }}">{{ __('shopping.mine') }}<x-symbol name="close" class="size-4"/></button>
                            </form>
                        @else
                            <span class="max-w-24 text-right text-sm text-muted wrap-break-word">{{ $item->assignee->name }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="px-1 leading-relaxed text-muted">{{ __('shopping.empty') }}</p>
    @endforelse
</x-layout>
