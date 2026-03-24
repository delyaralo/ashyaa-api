<?php

namespace App\Filament\Resources\ListingResource\Pages;

use App\Filament\Resources\ListingResource;
use App\Models\Listing;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListListings extends ListRecords
{
    protected static string $resource = ListingResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(Listing::count())
                ->icon('heroicon-o-squares-2x2'),

            'pending' => Tab::make('Pending Approval')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'pending_review'))
                ->badge(Listing::where('status', 'pending_review')->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-clock'),

            'active' => Tab::make('Active')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'active'))
                ->badge(Listing::where('status', 'active')->count())
                ->badgeColor('success')
                ->icon('heroicon-o-check-circle'),

            'sold' => Tab::make('Sold')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'sold'))
                ->badge(Listing::where('status', 'sold')->count())
                ->badgeColor('info')
                ->icon('heroicon-o-check-badge'),

            'rejected' => Tab::make('Rejected / Removed')
                ->modifyQueryUsing(fn ($query) => $query->whereIn('status', ['removed', 'expired']))
                ->badge(Listing::whereIn('status', ['removed', 'expired'])->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-x-circle'),
        ];
    }
}
