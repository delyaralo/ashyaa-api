<?php

namespace App\Filament\Resources\ReportResource\Pages;

use App\Filament\Resources\ReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewReport extends ViewRecord
{
    protected static string $resource = ReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            Actions\Action::make('resolve')
                ->action(fn () => $this->record->update(['status' => 'resolved']))
                ->requiresConfirmation()
                ->visible(fn () => in_array($this->record->status, ['pending', 'reviewed']))
                ->color('success')
                ->icon('heroicon-o-check-circle'),

            Actions\Action::make('dismiss')
                ->action(fn () => $this->record->update(['status' => 'dismissed']))
                ->requiresConfirmation()
                ->visible(fn () => in_array($this->record->status, ['pending', 'reviewed']))
                ->color('gray')
                ->icon('heroicon-o-x-circle'),
        ];
    }
}
