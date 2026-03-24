<?php

namespace App\Filament\Widgets;

use App\Models\Listing;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestListingsWidget extends BaseWidget
{
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Latest Listings';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Listing::query()
                    ->with(['user', 'category', 'city', 'images'])
                    ->latest()
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\ImageColumn::make('images.0.thumbnail_url')
                    ->label('Image')
                    ->circular()
                    ->defaultImageUrl(fn () => 'https://ui-avatars.com/api/?name=No+Image&background=e2e8f0&color=94a3b8')
                    ->getStateUsing(fn (Listing $record) => $record->images->first()?->thumbnail_url ?? $record->images->first()?->image_url),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (Listing $record) => $record->title),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Seller')
                    ->description(fn (Listing $record) => $record->user?->phone),

                Tables\Columns\TextColumn::make('price')
                    ->label('Price (IQD)')
                    ->numeric(thousandsSeparator: ',')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending_review' => 'warning',
                        'sold' => 'info',
                        'expired', 'removed' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->url(fn (Listing $record): string => route('filament.admin.resources.listings.view', ['record' => $record]))
                    ->icon('heroicon-o-eye')
                    ->color('info'),

                Tables\Actions\Action::make('approve')
                    ->action(fn (Listing $record) => $record->update(['status' => 'active']))
                    ->requiresConfirmation()
                    ->visible(fn (Listing $record) => $record->status === 'pending_review')
                    ->color('success')
                    ->icon('heroicon-o-check-circle'),

                Tables\Actions\Action::make('reject')
                    ->action(fn (Listing $record) => $record->update(['status' => 'removed']))
                    ->requiresConfirmation()
                    ->visible(fn (Listing $record) => $record->status === 'pending_review')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle'),
            ])
            ->paginated(false);
    }
}
