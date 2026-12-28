<?php

namespace App\Filament\Widgets;

use App\Models\Member;
use App\Models\Trip;
use App\Models\User;
use App\Support\LocalDate;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Only numbers: what a group plans is nobody else's business */
class Overview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $version = is_file(base_path('VERSION_HASH')) ? trim((string) file_get_contents(base_path('VERSION_HASH'))) : '';

        return [
            Stat::make(__('admin.overview.trips'), Trip::count())
                ->description(__('admin.overview.trips_open', ['count' => Trip::where('ends_on', '>=', LocalDate::today())->count()])),
            Stat::make(__('admin.overview.members'), Member::whereNull('removed_at')->count())
                ->description(__('admin.overview.members_text')),
            Stat::make(__('admin.overview.users'), User::count())
                ->description(__('admin.overview.users_new', ['count' => User::where('created_at', '>=', now()->subDays(30))->count()])),
            Stat::make(__('admin.overview.version'), $version !== '' ? $version : __('admin.overview.version_unknown')),
        ];
    }
}
