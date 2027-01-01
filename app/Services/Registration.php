<?php

namespace App\Services;

use App\Enums\RegistrationMode;
use App\Models\Setting;
use App\Models\User;

/**
 * Who may get an account and create trips. The operator decides that in the admin area.
 */
class Registration
{
    private const SETTING = 'registration';

    /** Without a setting, and while the database is unreachable, nobody gets in without an invitation */
    public function mode(): RegistrationMode
    {
        return RegistrationMode::tryFrom((string) ($this->settings()['mode'] ?? '')) ?? RegistrationMode::Invite;
    }

    public function isOpen(): bool
    {
        return $this->mode() === RegistrationMode::Open;
    }

    /** First name of the operator for the question in the request form, null if none is set */
    public function operator(): ?string
    {
        $name = $this->settings()['operator'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    public function save(RegistrationMode $mode, ?string $operator): void
    {
        Setting::updateOrCreate(['key' => self::SETTING], ['value' => ['mode' => $mode->value, 'operator' => $operator]]);
    }

    /** People who only joined through the link of a trip take part there, but need an invitation for trips of their own */
    public function mayCreateTrips(User $user): bool
    {
        return $user->can_create_trips || $this->isOpen();
    }

    /**
     * The way to an account for someone who has none, null while registration is closed
     *
     * @return array{url: string, label: string}|null
     */
    public function entry(): ?array
    {
        return match ($this->mode()) {
            RegistrationMode::Open => ['url' => route('register'), 'label' => __('start.create')],
            RegistrationMode::Invite => ['url' => route('invitation.request'), 'label' => __('invitation.request')],
            RegistrationMode::Closed => null,
        };
    }

    /** @return array<string, mixed> */
    private function settings(): array
    {
        return rescue(fn () => Setting::find(self::SETTING)->value ?? [], []);
    }
}
