<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * Someone who asked for an account or was invited by the operator. Only InvitationService changes the status.
 *
 * @property InvitationStatus $status
 * @property ?CarbonImmutable $expires_at
 * @property ?CarbonImmutable $decided_at
 */
#[Fillable(['first_name', 'last_name', 'email', 'phone', 'message'])]
#[Hidden(['token_hash'])]
class Invitation extends Model
{
    protected $attributes = ['status' => InvitationStatus::Pending->value];

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'message' => 'encrypted',
            'status' => InvitationStatus::class,
            'expires_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
        ];
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function expired(): bool
    {
        return $this->status === InvitationStatus::Invited && $this->expires_at?->isPast() === true;
    }
}
