<?php

namespace App\Models;

use App\Services\AdminAccountService;
use Database\Factories\AdminFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

/**
 * The person who runs this installation. Not a User: signing in to a trip never opens the admin area.
 * Created by AdminAccountService with the first sign-in link sent to ADMIN_EMAIL.
 *
 * @property string $email
 * @property ?string $username
 * @property ?string $password
 */
#[Hidden(['password'])]
class Admin extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasName, PasskeyUser
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, PasskeyAuthenticatable;

    /** Everything is set through AdminAccountService */
    protected $fillable = [];

    /** Admins are never remembered beyond their session */
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    /**
     * @return HasMany<AdminPasskey, $this>
     *
     * @phpstan-ignore method.childReturnType (the package's contract names its own model, which AdminPasskey extends)
     */
    public function passkeys(): HasMany
    {
        return $this->hasMany(AdminPasskey::class, 'user_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return app(AdminAccountService::class)->isAdminEmail($this->email);
    }

    /** The password only counts together with the authenticator app */
    public function canUsePassword(): bool
    {
        return filled($this->password) && filled($this->getAppAuthenticationSecret());
    }

    public function getFilamentName(): string
    {
        return $this->username ?? $this->email;
    }
}
