<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\User;

/** The admin area. People change and delete their own account in AccountController. */
class UserPolicy
{
    public function viewAny(mixed $user): bool
    {
        return $user instanceof Admin;
    }

    public function delete(mixed $user, User $account): bool
    {
        return $user instanceof Admin;
    }
}
