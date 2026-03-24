<?php

namespace App\Filament\Resources\ListingResource\Pages;

use App\Filament\Resources\ListingResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewListing extends ViewRecord
{
    protected static string $resource = ListingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->icon('heroicon-o-pencil'),

            Actions\Action::make('approve')
                ->action(fn () => $this->record->update(['status' => 'active']))
                ->requiresConfirmation()
                ->visible(fn () => $this->record->status === 'pending_review')
                ->color('success')
                ->icon('heroicon-o-check-circle'),

            Actions\Action::make('reject')
                ->action(fn () => $this->record->update(['status' => 'removed']))
                ->requiresConfirmation()
                ->visible(fn () => in_array($this->record->status, ['pending_review', 'active']))
                ->color('danger')
                ->icon('heroicon-o-x-circle'),

            Actions\Action::make('feature')
                ->action(fn () => $this->record->update(['is_featured' => !$this->record->is_featured]))
                ->label(fn () => $this->record->is_featured ? 'Unfeature' : 'Feature')
                ->icon('heroicon-o-star')
                ->color('warning'),

            Actions\DeleteAction::make(),
        ];
    }
}
