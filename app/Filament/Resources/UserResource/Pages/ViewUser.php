<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            Actions\Action::make('ban')
                ->action(fn () => $this->record->update(['status' => 'banned']))
                ->requiresConfirmation()
                ->color('danger')
                ->icon('heroicon-o-no-symbol')
                ->visible(fn () => $this->record->status !== 'banned'),

            Actions\Action::make('activate')
                ->action(fn () => $this->record->update(['status' => 'active']))
                ->requiresConfirmation()
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn () => $this->record->status !== 'active'),

            Actions\Action::make('suspend')
                ->action(fn () => $this->record->update(['status' => 'suspended']))
                ->requiresConfirmation()
                ->color('warning')
                ->icon('heroicon-o-pause-circle')
                ->visible(fn () => $this->record->status === 'active'),
        ];
    }
}
