<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum InvitationStatus: string implements HasColor, HasLabel
{
    /** The address is not confirmed yet, so the operator does not see the request */
    case Unconfirmed = 'unconfirmed';
    case Pending = 'pending';
    case Invited = 'invited';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return __("admin.invitations.status.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Invited => 'info',
            self::Accepted => 'success',
            self::Rejected, self::Unconfirmed => 'gray',
        };
    }
}
