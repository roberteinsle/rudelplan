<?php

namespace App\Filament\Resources\Trips;

use App\Filament\Resources\Trips\Pages\ManageTrips;
use App\Models\Trip;
use App\Services\TripService;
use App\Support\LocalDate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Shows that a trip exists, not what is planned in it: meals, costs and diets stay with the group */
class TripResource extends Resource
{
    protected static ?string $model = Trip::class;

    protected static ?string $slug = 'reisen';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    public static function getModelLabel(): string
    {
        return __('admin.trips.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.trips.many');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.name'))->searchable()->wrap(),
                TextColumn::make('starts_on')->label(__('admin.trips.dates'))->sortable()
                    ->formatStateUsing(fn (Trip $record): string => LocalDate::range($record->starts_on, $record->ends_on)),
                TextColumn::make('active_members_count')->label(__('admin.trips.members'))->counts('activeMembers'),
                TextColumn::make('created_at')->label(__('admin.created'))->sortable()
                    ->dateTime('d.m.Y', config('app.display_timezone')),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('admin.trips.empty'))
            ->emptyStateDescription(__('admin.trips.empty_text'))
            ->recordActions([
                DeleteAction::make()
                    ->modalHeading(fn (Trip $record): string => __('admin.trips.delete_title', ['name' => $record->name]))
                    ->modalDescription(__('admin.trips.delete_text'))
                    ->modalSubmitActionLabel(__('admin.trips.delete'))
                    ->using(function (Trip $record): bool {
                        app(TripService::class)->delete($record);

                        return true;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTrips::route('/')];
    }
}
