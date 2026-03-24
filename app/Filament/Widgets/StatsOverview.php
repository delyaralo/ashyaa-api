<?php

namespace App\Filament\Widgets;

use App\Models\Bid;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // Calculate trend data for the last 7 days
        $userCounts = [];
        $listingCounts = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $userCounts[] = User::whereDate('created_at', $date)->count();
            $listingCounts[] = Listing::whereDate('created_at', $date)->count();
        }

        $totalUsers = User::count();
        $activeListings = Listing::where('status', 'active')->count();
        $pendingApproval = Listing::where('status', 'pending_review')->count();
        $totalRevenue = Listing::where('status', 'sold')->sum('price');

        $activeBids = Bid::whereHas('listing', function ($q) {
            $q->where('status', 'active')
              ->whereIn('sell_type', ['bid', 'both'])
              ->where('bid_end_at', '>', now());
        })->count();

        $completedTransactions = Listing::where('status', 'sold')->count();
        $pendingReports = Report::where('status', 'pending')->count();
        $newUsersToday = User::whereDate('created_at', Carbon::today())->count();

        return [
            Stat::make('Total Users', number_format($totalUsers))
                ->description('All registered users')
                ->descriptionIcon('heroicon-m-users')
                ->chart($userCounts)
                ->color('success')
                ->icon('heroicon-o-users'),

            Stat::make('Active Listings', number_format($activeListings))
                ->description('Currently live')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->chart($listingCounts)
                ->color('primary')
                ->icon('heroicon-o-shopping-bag'),

            Stat::make('Pending Approval', number_format($pendingApproval))
                ->description('Awaiting review')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingApproval > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-clock'),

            Stat::make('Total Revenue', number_format($totalRevenue) . ' IQD')
                ->description('From sold items')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->icon('heroicon-o-banknotes'),

            Stat::make('Active Bids', number_format($activeBids))
                ->description('On live auctions')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('info')
                ->icon('heroicon-o-arrow-trending-up'),

            Stat::make('Completed Sales', number_format($completedTransactions))
                ->description('Successfully sold')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success')
                ->icon('heroicon-o-check-badge'),

            Stat::make('Pending Reports', number_format($pendingReports))
                ->description('Need attention')
                ->descriptionIcon('heroicon-m-flag')
                ->color($pendingReports > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-flag'),

            Stat::make('New Users Today', number_format($newUsersToday))
                ->description('Joined today')
                ->descriptionIcon('heroicon-m-user-plus')
                ->color('info')
                ->icon('heroicon-o-user-plus'),
        ];
    }
}
