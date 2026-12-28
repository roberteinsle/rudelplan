<x-layout :title="__('app.nav.more')" nav>
    <x-page-title :title="__('app.nav.more')" :subtitle="$trip->name"/>
    <nav class="card divided py-2" aria-label="{{ __('app.nav.more') }}">
        @foreach (array_filter([
            [route('members.index', $trip), 'users', __($me->is_organizer ? 'trips.group_and_invite' : 'members.title')],
            [route('diet.edit', [$trip, $me]), 'leaf', __('diet.mine')],
            $me->is_organizer ? [route('trips.edit', $trip), 'pencil', __('trips.edit')] : null,
            [route('trips.index'), 'calendar', __('trips.all')],
            [route('account.show'), 'user', __('account.title')],
        ]) as [$url, $icon, $label])
            <a href="{{ $url }}" class="row-link"><span class="icon-tile"><x-symbol :name="$icon"/></span><span class="flex-1">{{ $label }}</span><x-symbol name="chevron-right" class="text-petrol"/></a>
        @endforeach
    </nav>
    @unless ($me->is_organizer)
        <div class="text-center">
            <x-confirm id="leave" :action="route('members.leave', $trip)" method="POST" :label="__('members.leave')" :title="__('members.leave_title', ['trip' => $trip->name])">{{ __('members.leave_warning') }}</x-confirm>
        </div>
    @endunless
</x-layout>
