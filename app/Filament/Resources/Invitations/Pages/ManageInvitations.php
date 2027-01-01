<?php

namespace App\Filament\Resources\Invitations\Pages;

use App\Enums\RegistrationMode;
use App\Filament\Resources\Invitations\InvitationResource;
use App\Services\InvitationService;
use App\Services\LoginCodeService;
use App\Services\Registration;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageInvitations extends ManageRecords
{
    protected static string $resource = InvitationResource::class;

    public function getSubheading(): string
    {
        return __('admin.registration.current', ['mode' => app(Registration::class)->mode()->getLabel()]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('registration')
                ->label(__('admin.registration.action'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->authorize(fn (): bool => InvitationResource::canCreate())
                ->fillForm(fn (Registration $registration): array => ['mode' => $registration->mode()->value, 'operator' => $registration->operator(), 'operator_full_name' => $registration->operatorFullName(), 'guide_url' => $registration->guideUrl()])
                ->schema([
                    Radio::make('mode')->label(__('admin.registration.mode'))->options(RegistrationMode::class)->required(),
                    TextInput::make('operator')->label(__('admin.registration.operator'))->helperText(__('admin.registration.operator_hint'))->maxLength(40),
                    TextInput::make('operator_full_name')->label(__('admin.registration.full_name'))->helperText(__('admin.registration.full_name_hint'))->maxLength(80),
                    TextInput::make('guide_url')->label(__('admin.registration.guide'))->helperText(__('admin.registration.guide_hint'))->placeholder('https://')->url()->startsWith('https://')->maxLength(255),
                ])
                ->modalDescription(__('admin.registration.text'))
                ->modalSubmitActionLabel(__('app.save'))
                ->action(function (array $data, Registration $registration): void {
                    $mode = $data['mode'];
                    $registration->save($mode instanceof RegistrationMode ? $mode : RegistrationMode::from($mode), $data['operator'] ?? null, $data['guide_url'] ?? null, $data['operator_full_name'] ?? null);
                    Notification::make()->success()->title(__('admin.registration.saved'))->send();
                }),
            Action::make('invite')
                ->label(__('admin.invitations.invite'))
                ->icon(Heroicon::OutlinedPlus)
                ->authorize(fn (): bool => InvitationResource::canCreate())
                // While registration is closed the link would not work
                ->visible(fn (Registration $registration): bool => $registration->mode() !== RegistrationMode::Closed)
                ->schema([
                    TextInput::make('first_name')->label(__('invitation.first_name'))->required()->maxLength(60),
                    TextInput::make('last_name')->label(__('invitation.last_name'))->maxLength(60),
                    TextInput::make('email')->label(__('admin.email'))->email()->required()->maxLength(255),
                ])
                ->modalDescription(__('admin.invitations.invite_text', ['days' => InvitationService::DAYS]))
                ->modalSubmitActionLabel(__('admin.invitations.send'))
                ->action(function (array $data, InvitationService $invitations): void {
                    $data['email'] = LoginCodeService::normalizeEmail($data['email']);
                    InvitationResource::notifySent($data['email'], fn () => $invitations->invite($data));
                }),
        ];
    }
}
