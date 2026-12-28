<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\Settlement;

class SettlementPolicy
{
    public function delete(Member $me, Settlement $settlement): bool
    {
        return $me->trip_id === $settlement->trip_id
            && self::involves($me, $settlement->from_member_id, $settlement->to_member_id);
    }

    public static function involves(Member $me, int $from, int $to): bool
    {
        return $me->is_organizer || in_array($me->id, [$from, $to], true);
    }
}
