<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property bool $can_create_trips false for people who only joined through the link of a trip
 *
 * Someone who can sign in to trips; the admin area has its own accounts (Admin). Invited people have no e-mail address until they add one.
 */
#[Fillable(['name'])]
#[Hidden(['remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'can_create_trips' => 'boolean',
        ];
    }

    /**
     * There are no passwords. Laravel ignores the "remember me" cookie of users whose
     * password is not a string, so this must not return null.
     */
    public function getAuthPassword(): string
    {
        return '';
    }

    /**
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }
}
