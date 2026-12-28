<?php

namespace App\Modules;

use App\Models\Member;
use App\Models\ShoppingItem;
use App\Models\Trip;
use Illuminate\Contracts\View\View;

class ShoppingModule implements TripModule
{
    public function label(): string
    {
        return __('shopping.nav');
    }

    public function icon(): string
    {
        return 'cart';
    }

    public function route(): string
    {
        return 'shopping.index';
    }

    public function startCard(Trip $trip, Member $me): ?View
    {
        $open = $trip->items()->whereNull('done_at')->get(['id', 'assigned_member_id']);

        if ($open->isEmpty()) {
            return null;
        }

        return view('shopping.start-card', [
            'open' => $open->count(),
            'mine' => $open->where('assigned_member_id', $me->id)->count(),
            'unassigned' => $open->whereNull('assigned_member_id')->count(),
        ]);
    }

    public function keepsMember(Member $member): bool
    {
        return false;
    }

    public function memberRemoved(Member $member): void
    {
        ShoppingItem::where('assigned_member_id', $member->id)->update(['assigned_member_id' => null]);
    }
}
