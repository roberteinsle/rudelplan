<?php

namespace App\Filament\Pages;

use App\Models\Admin;
use App\Services\AdminAccountService;
use App\Services\LoginCodeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\Actions\RegenerateAppAuthenticationRecoveryCodesAction;
use Filament\Auth\MultiFactor\App\Actions\SetUpAppAuthenticationAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use LogicException;

class SignInMethods extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'anmeldung';

    public static function getNavigationLabel(): string
    {
        return __('admin.methods.title');
    }

    public function getTitle(): string
    {
        return __('admin.methods.title');
    }

    public function content(Schema $schema): Schema
    {
        $admin = $this->admin();
        $app = $this->appAuthentication();

        return $schema->components([
            Section::make(__('admin.passkeys.title'))
                ->description(__('admin.passkeys.text'))
                ->schema([
                    View::make('filament.passkeys')->viewData(fn (): array => ['passkeys' => $admin->passkeys()->latest('id')->get()]),
                ]),
            Section::make(__('admin.link.title'))
                ->description(__('admin.link.text', ['email' => $admin->email])),
            Section::make(__('admin.password.title'))
                ->description(__('admin.password.text'))
                ->schema([
                    Text::make(fn (): string => match (true) {
                        $admin->canUsePassword() => __('admin.password.active', ['username' => $admin->username]),
                        filled($admin->password) => __('admin.password.app_missing'),
                        default => __('admin.password.off'),
                    })->badge()->color(fn (): string => match (true) {
                        $admin->canUsePassword() => 'success',
                        filled($admin->password) => 'warning',
                        default => 'gray',
                    }),
                    Actions::make([
                        $this->setPasswordAction(),
                        SetUpAppAuthenticationAction::make($app)
                            ->label(__('admin.password.connect_app'))
                            ->visible(fn (): bool => filled($admin->password) && ! $app->isEnabled($admin)),
                        RegenerateAppAuthenticationRecoveryCodesAction::make($app)
                            ->label(__('admin.password.new_codes'))
                            ->visible(fn (): bool => $admin->canUsePassword()),
                        $this->removePasswordAction(),
                    ]),
                ]),
        ]);
    }

    public function deletePasskeyAction(): Action
    {
        return Action::make('deletePasskey')
            ->label(__('admin.passkeys.delete'))
            ->link()
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('admin.passkeys.delete_title'))
            ->modalDescription(__('admin.passkeys.delete_text'))
            ->modalSubmitActionLabel(__('admin.passkeys.delete_confirm'))
            ->action(function (array $arguments): void {
                $passkey = $this->admin()->passkeys()->findOrFail((int) ($arguments['passkey'] ?? 0));
                app(AdminAccountService::class)->removePasskey($this->admin(), $passkey);
                Notification::make()->success()->title(__('admin.passkeys.deleted'))->send();
            });
    }

    public function setPasswordAction(): Action
    {
        return Action::make('setPassword')
            ->label(fn (): string => __($this->admin()->password === null ? 'admin.password.set' : 'admin.password.change'))
            ->icon(Heroicon::OutlinedLockClosed)
            ->link()
            ->modalWidth('md')
            ->closeModalByClickingAway(false)
            ->fillForm(fn (): array => ['username' => $this->admin()->username])
            ->schema([
                TextInput::make('username')
                    ->label(__('admin.username'))
                    ->helperText(__('admin.password.username_hint'))
                    ->autocomplete('username')
                    ->mutateStateForValidationUsing(fn (mixed $state): string => LoginCodeService::normalizeEmail($state))
                    ->dehydrateStateUsing(fn (mixed $state): string => LoginCodeService::normalizeEmail($state))
                    ->required()
                    ->string()
                    ->minLength(3)
                    ->maxLength(40)
                    ->regex('/^[a-z0-9._-]+$/D')
                    ->rule(fn () => Rule::unique('admins', 'username')->ignore($this->admin()->id)),
                TextInput::make('password')
                    ->label(__('admin.password.new'))
                    ->helperText(__('admin.password.hint'))
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required()
                    ->string()
                    // bcrypt ignores everything after 72 bytes
                    ->rules([Password::min(12), 'max:72'])
                    ->same('passwordConfirmation')
                    ->validationAttribute(__('admin.password.new')),
                TextInput::make('passwordConfirmation')
                    ->label(__('admin.password.repeat'))
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required()
                    ->dehydrated(false),
            ])
            ->modalSubmitActionLabel(__('admin.password.save'))
            ->action(function (array $data): void {
                $admin = $this->admin();
                app(AdminAccountService::class)->setPassword($admin, $data['username'], $data['password']);
                // Keeps this session signed in, all others with the old password end
                session()->put('password_hash_admin', $admin->password);
                Notification::make()->success()->title(__('admin.password.saved'))
                    ->body($admin->canUsePassword() ? null : __('admin.password.saved_app_missing'))->send();
            });
    }

    public function removePasswordAction(): Action
    {
        return Action::make('removePassword')
            ->label(__('admin.password.remove'))
            ->link()
            ->color('danger')
            ->visible(fn (): bool => filled($this->admin()->password))
            ->requiresConfirmation()
            ->modalHeading(__('admin.password.remove_title'))
            ->modalDescription(__('admin.password.remove_text'))
            ->modalSubmitActionLabel(__('admin.password.remove'))
            ->action(function (): void {
                app(AdminAccountService::class)->removePassword($this->admin());
                session()->forget('password_hash_admin');
                Notification::make()->success()->title(__('admin.password.removed'))->send();
            });
    }

    private function admin(): Admin
    {
        $admin = Filament::auth()->user();
        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }

    private function appAuthentication(): AppAuthentication
    {
        $provider = Filament::getMultiFactorAuthenticationProviders()['app'] ?? null;

        return $provider instanceof AppAuthentication ? $provider : throw new LogicException('The authenticator app is not configured.');
    }
}
