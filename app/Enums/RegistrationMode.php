<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/** Who may get an account of their own. Invite links of trips work in every mode. */
enum RegistrationMode: string implements HasDescription, HasLabel
{
    case Open = 'open';
    case Invite = 'invite';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return __("admin.registration.modes.{$this->value}.label");
    }

    public function getDescription(): string
    {
        return __("admin.registration.modes.{$this->value}.text");
    }
}
