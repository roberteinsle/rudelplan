<?php

namespace App\Filament\Resources\Invitations;

use App\Enums\InvitationStatus;
use App\Enums\RegistrationMode;
use App\Filament\Resources\Invitations\Pages\ManageInvitations;
use App\Models\Invitation;
use App\Services\InvitationService;
use App\Services\Registration;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Throwable;

/** People who asked for an account, and those the operator invited */
class InvitationResource extends Resource
{
    protected static ?string $model = Invitation::class;

    protected static ?string $slug = 'einladungen';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    public static function getModelLabel(): string
    {
        return __('admin.invitations.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.invitations.many');
    }

    /**
     * Requests whose address is not confirmed stay out of sight
     *
     * @return Builder<Invitation>
     */
    public static function getEloquentQuery(): Builder
    {
        return Invitation::query()->where('status', '!=', InvitationStatus::Unconfirmed);
    }

    /** Requests that wait for a decision */
    public static function getNavigationBadge(): ?string
    {
        $count = Invitation::where('status', InvitationStatus::Pending)->count();

        return $count === 0 ? null : ($count > 99 ? '99+' : (string) $count);
    }

    public static function table(Table $table): Table
    {
        return $table
            // The operator often comes here on the phone, straight from the mail
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('first_name')->label(__('admin.name'))->wrap()->searchable(['first_name', 'last_name'])
                    ->formatStateUsing(fn (Invitation $record): string => $record->fullName())
                    ->description(fn (Invitation $record): ?string => $record->created_at?->timezone(config('app.display_timezone'))->format('d.m.Y')),
                TextColumn::make('email')->label(__('admin.invitations.contact'))->searchable()
                    ->description(fn (Invitation $record): ?string => $record->phone),
                TextColumn::make('message')->label(__('admin.invitations.message'))->wrap()->placeholder('–'),
                TextColumn::make('status')->label(__('admin.invitations.state'))->badge()
                    ->description(fn (Invitation $record): ?string => match (true) {
                        $record->expired() => __('admin.invitations.expired'),
                        $record->expires_at !== null => __('admin.invitations.valid_until', ['date' => $record->expires_at->timezone(config('app.display_timezone'))->format('d.m.Y')]),
                        default => null,
                    }),
            ])
            // What waits for a decision comes first
            ->defaultSort(fn ($query) => $query->orderByRaw("status = 'pending' desc")->orderByDesc('id'))
            ->emptyStateHeading(__('admin.invitations.empty'))
            ->emptyStateDescription(__('admin.invitations.empty_text'))
            ->recordActions([
                Action::make('send')
                    ->label(fn (Invitation $record): string => __($record->status === InvitationStatus::Invited ? 'admin.invitations.resend' : 'admin.invitations.send'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Invitation $record, Registration $registration): bool => $record->status !== InvitationStatus::Accepted && $registration->mode() !== RegistrationMode::Closed)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Invitation $record): string => __('admin.invitations.send_title', ['name' => $record->fullName()]))
                    ->modalDescription(fn (Invitation $record): string => __('admin.invitations.send_text', ['email' => $record->email, 'days' => InvitationService::DAYS]))
                    ->modalSubmitActionLabel(__('admin.invitations.send'))
                    ->action(fn (Invitation $record) => self::notifySent($record->email, fn () => app(InvitationService::class)->send($record))),
                Action::make('reject')
                    ->label(__('admin.invitations.reject'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (Invitation $record): bool => in_array($record->status, [InvitationStatus::Pending, InvitationStatus::Invited], true))
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Invitation $record): string => __('admin.invitations.reject_title', ['name' => $record->fullName()]))
                    ->modalDescription(__('admin.invitations.reject_text', ['days' => InvitationService::KEEP_DAYS]))
                    ->modalSubmitActionLabel(__('admin.invitations.reject'))
                    ->action(function (Invitation $record): void {
                        app(InvitationService::class)->reject($record);
                        Notification::make()->success()->title(__('admin.invitations.rejected'))->send();
                    }),
                DeleteAction::make()
                    ->modalHeading(fn (Invitation $record): string => __('admin.invitations.delete_title', ['name' => $record->fullName()]))
                    ->modalDescription(fn (Invitation $record): string => __($record->status === InvitationStatus::Accepted ? 'admin.invitations.delete_accepted' : 'admin.invitations.delete_text', ['email' => $record->email]))
                    ->modalSubmitActionLabel(__('admin.invitations.delete'))
                    ->using(function (Invitation $record): bool {
                        app(InvitationService::class)->delete($record);

                        return true;
                    }),
            ]);
    }

    /** @param  callable(): mixed  $send */
    public static function notifySent(string $email, callable $send): void
    {
        try {
            $send();
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->danger()->title(__('admin.invitations.failed'))
                ->body(e(Str::limit($exception->getMessage(), 300)))->persistent()->send();

            return;
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            Notification::make()->warning()->title(__('admin.test_mail.not_configured'))->body(__('admin.test_mail.not_configured_text'))->persistent()->send();

            return;
        }

        Notification::make()->success()->title(__('admin.invitations.sent'))->body(__('admin.invitations.sent_text', ['email' => e($email)]))->send();
    }

    public static function getPages(): array
    {
        return ['index' => ManageInvitations::route('/')];
    }
}
