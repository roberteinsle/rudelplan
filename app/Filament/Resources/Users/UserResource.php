<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Services\AccountService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'konten';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getModelLabel(): string
    {
        return __('admin.users.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users.many');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.name'))->searchable()->wrap(),
                TextColumn::make('email')->label(__('admin.email'))->searchable()->placeholder(__('admin.users.no_email')),
                TextColumn::make('members_count')->label(__('admin.trips.many'))->counts('members'),
                IconColumn::make('can_create_trips')->label(__('admin.users.creates_trips'))->boolean(),
                TextColumn::make('created_at')->label(__('admin.created'))->sortable()
                    ->dateTime('d.m.Y', config('app.display_timezone')),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('admin.users.empty'))
            ->emptyStateDescription(__('admin.users.empty_text'))
            ->recordActions([
                DeleteAction::make()
                    ->modalHeading(fn (User $record): string => __('admin.users.delete_title', ['name' => $record->name]))
                    ->modalDescription(__('admin.users.delete_text'))
                    ->modalSubmitActionLabel(__('admin.users.delete'))
                    ->failureNotificationTitle(__('admin.users.delete_blocked'))
                    ->using(function (User $record): bool {
                        $accounts = app(AccountService::class);

                        // The same rule as in the account settings: a trip must not lose the person who runs it
                        if ($accounts->organizedTrips($record)->isNotEmpty()) {
                            return false;
                        }

                        $accounts->delete($record);

                        return true;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
