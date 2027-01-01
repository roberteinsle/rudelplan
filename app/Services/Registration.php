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
        return $this->text('operator');
    }

    /** For the mail after a request: who decides about it */
    public function operatorFullName(): ?string
    {
        return $this->text('operator_full_name') ?? $this->operator();
    }

    /** The operator's own guide to setting up a server, linked on the start page next to the manual of the app */
    public function guideUrl(): ?string
    {
        $url = $this->text('guide_url');

        return $url !== null && preg_match('~^https://[^\s]+$~i', $url) === 1 ? $url : null;
    }

    public function save(RegistrationMode $mode, ?string $operator, ?string $guideUrl = null, ?string $operatorFullName = null): void
    {
        Setting::updateOrCreate(['key' => self::SETTING], ['value' => ['mode' => $mode->value, 'operator' => $operator, 'guide_url' => $guideUrl, 'operator_full_name' => $operatorFullName]]);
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

    private function text(string $key): ?string
    {
        $value = $this->settings()[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /** @return array<string, mixed> */
    private function settings(): array
    {
        return rescue(fn () => Setting::find(self::SETTING)->value ?? [], []);
    }
}
