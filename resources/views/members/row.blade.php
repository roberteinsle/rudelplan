@php
    $details = array_filter([
        $member->is($me) ? __('members.you') : null,
        $member->is_organizer ? __('members.organizer') : null,
        $member->is_child ? __($member->shares_costs ? 'members.child_pays' : 'members.child_free') : null,
        ! $member->is_child && $member->user_id === null && $member->removed_at === null ? __('members.not_joined') : null,
        $member->removed_at !== null ? __($member->shares_costs ? 'members.pays' : 'members.pays_not') : null,
    ]);
@endphp
<li class="flex min-h-14 items-center gap-3 py-2">
    <span class="initials" aria-hidden="true">{{ $member->initials() }}</span>
    <div class="min-w-0 flex-1">
        <p class="font-semibold wrap-break-word">{{ $member->name }}</p>
        @if ($details)
            <p class="text-sm text-muted">{{ implode(', ', $details) }}</p>
        @endif
    </div>
    @if (Gate::forUser($me)->allows('update', $member))
        <a href="{{ route('members.edit', [$trip, $member]) }}" class="button button-plain button-small -mr-3" aria-label="{{ __('members.edit_name', ['name' => $member->name]) }}"><x-symbol name="pencil" class="size-5"/>{{ __('app.edit') }}</a>
    @endif
</li>
