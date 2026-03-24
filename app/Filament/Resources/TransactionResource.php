<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages;
use App\Models\Listing;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TransactionResource extends Resource
{
    protected static ?string $model = Listing::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'Marketplace';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Transactions';
    protected static ?string $modelLabel = 'Transaction';
    protected static ?string $pluralModelLabel = 'Transactions';
    protected static ?string $slug = 'transactions';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Transaction Details')
                ->schema([
                    Infolists\Components\TextEntry::make('id')
                        ->label('Transaction ID'),
                    Infolists\Components\TextEntry::make('title')
                        ->label('Item')
                        ->weight('bold'),
                    Infolists\Components\TextEntry::make('price')
                        ->numeric(thousandsSeparator: ',')
                        ->suffix(' IQD')
                        ->label('Final Price')
                        ->weight('bold')
                        ->size('lg')
                        ->color('success'),
                    Infolists\Components\TextEntry::make('sell_type')
                        ->badge()
                        ->label('Sale Method'),
                    Infolists\Components\TextEntry::make('sold_at')
                        ->dateTime()
                        ->label('Sold At'),
                ])
                ->columns(3),

            Infolists\Components\Section::make('Seller')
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

            Infolists\Components\Section::make('Buyer')
                ->schema([
                    Infolists\Components\TextEntry::make('soldToUser.name')
                        ->label('Name')
                        ->default('N/A'),
                    Infolists\Components\TextEntry::make('soldToUser.phone')
                        ->label('Phone')
                        ->default('N/A'),
                    Infolists\Components\TextEntry::make('currentBidder.name')
                        ->label('Winning Bidder')
                        ->visible(fn ($record) => in_array($record->sell_type, ['bid', 'both'])),
                ])
                ->columns(3),

            Infolists\Components\Section::make('Location')
                ->schema([
                    Infolists\Components\TextEntry::make('city.name_en')
                        ->label('City'),
                    Infolists\Components\TextEntry::make('neighborhood'),
                    Infolists\Components\TextEntry::make('category.name_en')
                        ->label('Category'),
                ])
                ->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(
                Listing::query()
                    ->where('status', 'sold')
                    ->with(['user', 'soldToUser', 'currentBidder', 'city', 'category'])
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('title')
                    ->label('Item')
                    ->searchable()
                    ->limit(25)
                    ->tooltip(fn (Listing $record) => $record->title)
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Seller')
                    ->description(fn (Listing $record) => $record->user?->phone)
                    ->searchable(),

                Tables\Columns\TextColumn::make('buyer_name')
                    ->label('Buyer')
                    ->getStateUsing(fn (Listing $record) =>
                        $record->soldToUser?->name ?? $record->currentBidder?->name ?? 'N/A')
                    ->description(fn (Listing $record) =>
                        $record->soldToUser?->phone ?? $record->currentBidder?->phone ?? ''),

                Tables\Columns\TextColumn::make('price')
                    ->label('Final Price (IQD)')
                    ->numeric(thousandsSeparator: ',')
                    ->sortable()
                    ->color('success')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('sell_type')
                    ->label('Method')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'direct_buy' => 'success',
                        'bid' => 'warning',
                        'both' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'direct_buy' => 'Direct',
                        'bid' => 'Auction',
                        'both' => 'Both',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('category.name_en')
                    ->label('Category')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('city.name_en')
                    ->label('City')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('sold_at')
                    ->label('Sold At')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('sell_type')
                    ->options([
                        'direct_buy' => 'Direct Buy',
                        'bid' => 'Auction',
                        'both' => 'Both',
                    ]),
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name_en')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('city_id')
                    ->label('City')
                    ->relationship('city', 'name_en')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('sold_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('Sold From'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Sold Until'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('sold_at', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('sold_at', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->defaultSort('sold_at', 'desc')
            ->striped();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'view' => Pages\ViewTransaction::route('/{record}'),
        ];
    }
}
