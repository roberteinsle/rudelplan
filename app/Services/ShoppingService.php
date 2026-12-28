<?php

namespace App\Services;

use App\Models\Member;
use App\Models\ShoppingItem;
use App\Models\Trip;
use Illuminate\Support\Facades\DB;

class ShoppingService
{
    public function __construct(private readonly ActivityLog $log) {}

    /**
     * @param  array{name: string, quantity?: ?string, meal_id?: ?int}  $data
     */
    public function add(Trip $trip, array $data, Member $by): ShoppingItem
    {
        return DB::transaction(function () use ($trip, $data, $by) {
            $item = $trip->items()->create($data);
            $this->log->add($trip, $by, 'item_added', $item->name);

            return $item;
        });
    }

    /**
     * @param  array{name: string, quantity?: ?string, meal_id?: ?int}  $data
     */
    public function update(Trip $trip, ShoppingItem $item, array $data, Member $by): void
    {
        DB::transaction(function () use ($trip, $item, $data, $by) {
            $item->update($data);
            $this->log->add($trip, $by, 'item_updated', $item->name);
        });
    }

    public function setDone(Trip $trip, ShoppingItem $item, bool $done, Member $by): void
    {
        if (($item->done_at !== null) === $done) {
            return;
        }

        DB::transaction(function () use ($trip, $item, $done, $by) {
            $item->forceFill(['done_at' => $done ? now() : null]);

            // Whoever ticks off an unassigned item has bought it
            if ($done && $item->assigned_member_id === null) {
                $item->assigned_member_id = $by->id;
            }

            $item->save();
            $this->log->add($trip, $by, $done ? 'item_done' : 'item_open', $item->name);
        });
    }

    /**
     * Takes the item or gives it back. False if someone else was faster.
     */
    public function setAssigned(Trip $trip, ShoppingItem $item, bool $assigned, Member $by): bool
    {
        $changed = $trip->items()->whereKey($item->id)
            ->where('assigned_member_id', $assigned ? null : $by->id)
            ->update(['assigned_member_id' => $assigned ? $by->id : null]);

        if ($changed === 0) {
            return $assigned && $item->refresh()->assigned_member_id === $by->id;
        }

        $this->log->add($trip, $by, $assigned ? 'item_assigned' : 'item_unassigned', $item->name);

        return true;
    }

    public function delete(Trip $trip, ShoppingItem $item, Member $by): void
    {
        DB::transaction(function () use ($trip, $item, $by) {
            $item->delete();
            $this->log->add($trip, $by, 'item_deleted', $item->name);
        });
    }
}
