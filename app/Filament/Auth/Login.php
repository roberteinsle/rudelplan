<?php

namespace App\Filament\Auth;

use App\Models\Admin;
use App\Services\AdminAccountService;
use App\Services\LoginCodeService;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Passkey, link by e-mail, or username and password. The first two are plain requests
 * (AdminPasskeyController, AdminLinkController); the password with its second factor is Filament's.
 */
class Login extends BaseLogin
{
    private const ATTEMPTS_PER_HOUR = 20;

    public function authenticate(): ?LoginResponse
    {
        // Filament limits by address of the visitor only; this also slows down guessing from many addresses
        if (! $this->isSubmittingMultiFactorChallenge()) {
            $key = 'admin-password:'.hash('sha256', $this->username($this->data ?? []));

            if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS_PER_HOUR)) {
                throw ValidationException::withMessages(['data.username' => __('admin.login.throttled')]);
            }

            RateLimiter::hit($key, 3600);
        }

        $response = parent::authenticate();
        $admin = Filament::auth()->user();

        if ($response !== null && $admin instanceof Admin) {
            app(AdminAccountService::class)->signedIn($admin, 'password');
        }

        return $response;
    }

    public function getHeading(): string
    {
        return __($this->userUndertakingMultiFactorAuthentication === null ? 'admin.login.title' : 'admin.login.code_title');
    }

    public function getSubheading(): ?string
    {
        return $this->userUndertakingMultiFactorAuthentication === null ? null : __('admin.login.code_text');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('username')
                ->label(__('admin.username'))
                ->required()
                ->string()
                ->maxLength(255)
                ->autocomplete('username'),
            $this->getPasswordFormComponent(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        $choosing = fn (): bool => blank($this->userUndertakingMultiFactorAuthentication);

        return $schema->components([
            View::make('filament.sign-in-options')->visible($choosing),
            Section::make(__('admin.login.password_title'))
                ->collapsible()
                ->collapsed()
                ->compact()
                ->schema([$this->getFormContentComponent()])
                ->visible($choosing),
            $this->getMultiFactorChallengeFormContentComponent(),
        ]);
    }

    /** A password without the authenticator app fails like a wrong password */
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        return $user instanceof Admin && $user->canUsePassword() && parent::isUserAllowedToAccessPanel($user);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return ['username' => $this->username($data), 'password' => $data['password']];
    }

    protected function getPasswordFormComponent(): Component
    {
        $component = parent::getPasswordFormComponent();

        return $component instanceof TextInput ? $component->maxLength(255) : $component;
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages(['data.username' => __('admin.login.failed')]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function username(array $data): string
    {
        return LoginCodeService::normalizeEmail($data['username'] ?? null);
    }
}
