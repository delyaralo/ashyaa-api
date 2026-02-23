<?php

namespace App\Filament\Widgets;

use App\Models\Bid;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total Users', User::count())
                ->icon('heroicon-o-users')
                ->color('success'),
            Stat::make('Active Listings', Listing::where('status', 'active')->count())
                ->icon('heroicon-o-shopping-bag')
                ->color('primary'),
            Stat::make('Active Bids', Listing::bidding()->count())
                ->icon('heroicon-o-arrow-trending-up')
                ->color('warning'),
            Stat::make('Pending Reports', Report::where('status', 'pending')->count())
                ->icon('heroicon-o-flag')
                ->color('danger'),
        ];
    }
}
