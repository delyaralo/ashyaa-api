<?php

namespace App\Filament\Widgets;

use App\Models\Bid;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class RecentActivityWidget extends Widget
{
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';
    protected static string $view = 'filament.widgets.recent-activity-widget';

    public function getActivities(): Collection
    {
        $activities = collect();

        // Recent bids
        $recentBids = Bid::with(['user', 'listing'])
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Bid $bid) => [
                'type' => 'bid',
                'icon' => 'heroicon-o-arrow-trending-up',
                'color' => 'info',
                'title' => ($bid->user?->name ?? 'Unknown') . ' placed a bid',
                'description' => number_format($bid->amount) . ' IQD on "' . ($bid->listing?->title ?? 'Deleted listing') . '"',
                'time' => $bid->created_at,
            ]);

        // Recent sales
        $recentSales = Listing::with(['user', 'soldToUser'])
            ->where('status', 'sold')
            ->latest('sold_at')
            ->limit(5)
            ->get()
            ->map(fn (Listing $listing) => [
                'type' => 'sale',
                'icon' => 'heroicon-o-check-badge',
                'color' => 'success',
                'title' => '"' . $listing->title . '" was sold',
                'description' => number_format($listing->price) . ' IQD — Seller: ' . ($listing->user?->name ?? 'Unknown'),
                'time' => $listing->sold_at ?? $listing->updated_at,
            ]);

        // Recent reports
        $recentReports = Report::with(['reporter', 'listing'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Report $report) => [
                'type' => 'report',
                'icon' => 'heroicon-o-flag',
                'color' => 'danger',
                'title' => ($report->reporter?->name ?? 'Unknown') . ' reported a listing',
                'description' => 'Reason: ' . $report->reason . ' — "' . ($report->listing?->title ?? 'Deleted listing') . '"',
                'time' => $report->created_at,
            ]);

        // Recent new users
        $recentUsers = User::latest()
            ->limit(3)
            ->get()
            ->map(fn (User $user) => [
                'type' => 'user',
                'icon' => 'heroicon-o-user-plus',
                'color' => 'primary',
                'title' => 'New user registered',
                'description' => ($user->name ?? 'Unknown') . ' (' . $user->phone . ')',
                'time' => $user->created_at,
            ]);

        return $activities
            ->merge($recentBids)
            ->merge($recentSales)
            ->merge($recentReports)
            ->merge($recentUsers)
            ->sortByDesc('time')
            ->take(10)
            ->values();
    }
}
