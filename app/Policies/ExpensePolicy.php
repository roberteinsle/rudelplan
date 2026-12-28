<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\Member;

class ExpensePolicy
{
    /** Everyone sees all expenses, but only those involved change them */
    public function update(Member $me, Expense $expense): bool
    {
        return $me->trip_id === $expense->trip_id
            && ($me->is_organizer || in_array($me->id, [$expense->paid_by_member_id, $expense->created_by_member_id], true));
    }
}
