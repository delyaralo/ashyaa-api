<?php

namespace App\Filament\Resources\ReportResource\Pages;

use App\Filament\Resources\ReportResource;
use App\Models\Report;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(Report::count())
                ->icon('heroicon-o-squares-2x2'),

            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'pending'))
                ->badge(Report::where('status', 'pending')->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-clock'),

            'resolved' => Tab::make('Resolved')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'resolved'))
                ->badge(Report::where('status', 'resolved')->count())
                ->badgeColor('success')
                ->icon('heroicon-o-check-circle'),

            'dismissed' => Tab::make('Dismissed')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'dismissed'))
                ->badge(Report::where('status', 'dismissed')->count())
                ->badgeColor('gray')
                ->icon('heroicon-o-x-circle'),
        ];
    }
}
