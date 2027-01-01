<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Invitation;

/** Only the admin area; the people themselves use their link in InvitationController */
class InvitationPolicy
{
    public function viewAny(mixed $user): bool
    {
        return $user instanceof Admin;
    }

    public function create(mixed $user): bool
    {
        return $user instanceof Admin;
    }

    public function update(mixed $user, Invitation $invitation): bool
    {
        return $user instanceof Admin;
    }

    public function delete(mixed $user, Invitation $invitation): bool
    {
        return $user instanceof Admin;
    }
}
