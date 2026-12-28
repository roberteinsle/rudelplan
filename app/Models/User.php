<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Someone who can sign in. Invited people have no e-mail address until they add one.
 */
#[Fillable(['name'])]
#[Hidden(['remember_token'])]
class User extends Authenticatable implements FilamentUser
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

    public function canAccessPanel(Panel $panel): bool
    {
        $adminEmail = config('app.admin_email');

        return is_string($adminEmail) && trim($adminEmail) !== ''
            && $this->email !== null
            && Str::lower($this->email) === Str::lower(trim($adminEmail));
    }
}
