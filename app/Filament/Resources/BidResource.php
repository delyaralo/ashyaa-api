<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BidResource\Pages;
use App\Models\Bid;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BidResource extends Resource
{
    protected static ?string $model = Bid::class;
    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-up';
    protected static ?string $navigationGroup = 'Marketplace';
    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Bid Details')
                ->schema([
                    Infolists\Components\TextEntry::make('id')
                        ->label('Bid ID'),
                    Infolists\Components\TextEntry::make('amount')
                        ->numeric(thousandsSeparator: ',')
                        ->suffix(' IQD')
                        ->label('Amount')
                        ->weight('bold')
                        ->size('lg')
                        ->color('success'),
                    Infolists\Components\IconEntry::make('is_winning')
                        ->boolean()
                        ->label('Winning Bid'),
                    Infolists\Components\TextEntry::make('created_at')
                        ->dateTime()
                        ->label('Placed At'),
                ])
                ->columns(4),

            Infolists\Components\Section::make('Listing Information')
                ->schema([
                    Infolists\Components\TextEntry::make('listing.title')
                        ->label('Listing Title'),
                    Infolists\Components\TextEntry::make('listing.status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'active' => 'success',
                            'pending_review' => 'warning',
                            'sold' => 'info',
                            default => 'gray',
                        }),
                    Infolists\Components\TextEntry::make('listing.price')
                        ->numeric(thousandsSeparator: ',')
                        ->suffix(' IQD')
                        ->label('Listing Price'),
                    Infolists\Components\TextEntry::make('listing.current_bid')
                        ->numeric(thousandsSeparator: ',')
                        ->suffix(' IQD')
                        ->label('Current Highest Bid'),
                ])
                ->columns(4),

            Infolists\Components\Section::make('Bidder Information')
                ->schema([
                    Infolists\Components\TextEntry::make('user.name')
                        ->label('Name'),
                    Infolists\Components\TextEntry::make('user.phone')
                        ->label('Phone'),
                    Infolists\Components\TextEntry::make('user.trust_score')
                        ->label('Trust Score')
                        ->badge()
                        ->color(fn ($state): string => match (true) {
                            $state >= 70 => 'success',
                            $state >= 40 => 'warning',
                            default => 'danger',
                        }),
                ])
                ->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('listing.title')
                    ->label('Listing')
                    ->limit(30)
                    ->searchable()
                    ->tooltip(fn (Bid $record) => $record->listing?->title)
                    ->url(fn (Bid $record) => $record->listing_id
                        ? route('filament.admin.resources.listings.view', ['record' => $record->listing_id])
                        : null)
                    ->color('primary'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Bidder')
                    ->description(fn (Bid $record) => $record->user?->phone)
                    ->searchable(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount (IQD)')
                    ->numeric(thousandsSeparator: ',')
                    ->sortable()
                    ->color('success')
                    ->weight('bold'),

                Tables\Columns\IconColumn::make('is_winning')
                    ->boolean()
                    ->label('Winning')
                    ->trueIcon('heroicon-o-trophy')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('listing.status')
                    ->label('Listing Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'sold' => 'info',
                        default => 'gray',
                    })
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->label('Placed At'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_winning')
                    ->label('Winning Bids'),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('From'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Until'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBids::route('/'),
            'view' => Pages\ViewBid::route('/{record}'),
        ];
    }
}
