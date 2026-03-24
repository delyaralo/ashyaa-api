<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ListingResource\Pages;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ListingResource extends Resource
{
    protected static ?string $model = Listing::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationGroup = 'Marketplace';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getModel()::where('status', 'pending_review')->count();
        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Listing Details')
                ->schema([
                    Forms\Components\TextInput::make('title')
                        ->required()
                        ->maxLength(200)
                        ->columnSpanFull(),
                    Forms\Components\Textarea::make('description')
                        ->required()
                        ->rows(4)
                        ->columnSpanFull(),
                    Forms\Components\Select::make('status')
                        ->options([
                            'pending_review' => 'Pending Review',
                            'active' => 'Active',
                            'sold' => 'Sold',
                            'expired' => 'Expired',
                            'removed' => 'Removed',
                        ])
                        ->required()
                        ->native(false),
                    Forms\Components\Select::make('sell_type')
                        ->options([
                            'direct_buy' => 'Direct Buy',
                            'bid' => 'Bid',
                            'both' => 'Both',
                        ])
                        ->disabled()
                        ->native(false),
                    Forms\Components\Select::make('condition')
                        ->options([
                            'new' => 'New',
                            'like_new' => 'Like New',
                            'used' => 'Used',
                            'damaged' => 'Damaged',
                        ])
                        ->native(false),
                ])
                ->columns(2),

            Forms\Components\Section::make('Pricing')
                ->schema([
                    Forms\Components\TextInput::make('price')
                        ->numeric()
                        ->prefix('IQD')
                        ->label('Price (IQD)'),
                    Forms\Components\TextInput::make('price_usd')
                        ->numeric()
                        ->prefix('$')
                        ->label('Price (USD)'),
                    Forms\Components\TextInput::make('bid_start_price')
                        ->numeric()
                        ->prefix('IQD')
                        ->label('Bid Start Price'),
                    Forms\Components\TextInput::make('current_bid')
                        ->numeric()
                        ->prefix('IQD')
                        ->disabled()
                        ->label('Current Bid'),
                    Forms\Components\Toggle::make('is_negotiable')
                        ->label('Negotiable'),
                ])
                ->columns(2),

            Forms\Components\Section::make('Physical Details')
                ->schema([
                    Forms\Components\TextInput::make('weight')
                        ->numeric()
                        ->suffix('kg'),
                    Forms\Components\TextInput::make('length')
                        ->numeric()
                        ->suffix('cm'),
                ])
                ->columns(2),

            Forms\Components\Section::make('Settings')
                ->schema([
                    Forms\Components\Toggle::make('is_featured')
                        ->label('Featured Listing'),
                    Forms\Components\KeyValue::make('ai_analysis')
                        ->label('AI Analysis')
                        ->disabled()
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Images')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('images')
                        ->schema([
                            Infolists\Components\ImageEntry::make('image_url')
                                ->label('')
                                ->height(200)
                                ->width(200),
                        ])
                        ->grid(4)
                        ->columnSpanFull(),
                ])
                ->collapsible(),

            Infolists\Components\Section::make('Listing Information')
                ->schema([
                    Infolists\Components\TextEntry::make('id')
                        ->label('ID'),
                    Infolists\Components\TextEntry::make('title')
                        ->label('Title')
                        ->columnSpanFull()
                        ->weight('bold')
                        ->size('lg'),
                    Infolists\Components\TextEntry::make('description')
                        ->label('Description')
                        ->columnSpanFull(),
                    Infolists\Components\TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'active' => 'success',
                            'pending_review' => 'warning',
                            'sold' => 'info',
                            'expired', 'removed' => 'danger',
                            default => 'gray',
                        }),
                    Infolists\Components\TextEntry::make('sell_type')
                        ->badge()
                        ->color('primary'),
                    Infolists\Components\TextEntry::make('condition')
                        ->badge(),
                    Infolists\Components\IconEntry::make('is_featured')
                        ->boolean()
                        ->label('Featured'),
                    Infolists\Components\IconEntry::make('is_negotiable')
                        ->boolean()
                        ->label('Negotiable'),
                    Infolists\Components\TextEntry::make('view_count')
                        ->label('Views')
                        ->icon('heroicon-o-eye'),
                ])
                ->columns(3),

            Infolists\Components\Section::make('Pricing')
                ->schema([
                    Infolists\Components\TextEntry::make('price')
                        ->label('Price (IQD)')
                        ->numeric(thousandsSeparator: ',')
                        ->suffix(' IQD')
                        ->weight('bold')
                        ->size('lg'),
                    Infolists\Components\TextEntry::make('price_usd')
                        ->label('Price (USD)')
                        ->money('USD')
                        ->visible(fn ($record) => $record->price_usd > 0),
                    Infolists\Components\TextEntry::make('bid_start_price')
                        ->label('Bid Start')
                        ->numeric(thousandsSeparator: ',')
                        ->suffix(' IQD')
                        ->visible(fn ($record) => in_array($record->sell_type, ['bid', 'both'])),
                    Infolists\Components\TextEntry::make('current_bid')
                        ->label('Current Bid')
                        ->numeric(thousandsSeparator: ',')
                        ->suffix(' IQD')
                        ->color('success')
                        ->visible(fn ($record) => in_array($record->sell_type, ['bid', 'both'])),
                    Infolists\Components\TextEntry::make('bid_count')
                        ->label('Total Bids')
                        ->visible(fn ($record) => in_array($record->sell_type, ['bid', 'both'])),
                    Infolists\Components\TextEntry::make('bid_end_at')
                        ->label('Bid Ends At')
                        ->dateTime()
                        ->visible(fn ($record) => in_array($record->sell_type, ['bid', 'both'])),
                    Infolists\Components\TextEntry::make('ai_estimated_price')
                        ->label('AI Estimated Price')
                        ->numeric(thousandsSeparator: ',')
                        ->suffix(' IQD')
                        ->visible(fn ($record) => $record->ai_estimated_price > 0),
                ])
                ->columns(3),

            Infolists\Components\Section::make('Seller Information')
                ->schema([
                    Infolists\Components\TextEntry::make('user.name')
                        ->label('Seller Name'),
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
                    Infolists\Components\IconEntry::make('user.is_verified')
                        ->label('Verified Seller')
                        ->boolean(),
                ])
                ->columns(4),

            Infolists\Components\Section::make('Location')
                ->schema([
                    Infolists\Components\TextEntry::make('city.name_en')
                        ->label('City'),
                    Infolists\Components\TextEntry::make('neighborhood')
                        ->label('Neighborhood'),
                    Infolists\Components\TextEntry::make('lat')
                        ->label('Latitude'),
                    Infolists\Components\TextEntry::make('lng')
                        ->label('Longitude'),
                ])
                ->columns(4),

            Infolists\Components\Section::make('Physical Details')
                ->schema([
                    Infolists\Components\TextEntry::make('weight')
                        ->suffix(' kg')
                        ->visible(fn ($record) => $record->weight > 0),
                    Infolists\Components\TextEntry::make('length')
                        ->suffix(' cm')
                        ->visible(fn ($record) => $record->length > 0),
                ])
                ->columns(2)
                ->visible(fn ($record) => $record->weight > 0 || $record->length > 0),

            Infolists\Components\Section::make('Bid History')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('bids')
                        ->schema([
                            Infolists\Components\TextEntry::make('user.name')
                                ->label('Bidder'),
                            Infolists\Components\TextEntry::make('user.phone')
                                ->label('Phone'),
                            Infolists\Components\TextEntry::make('amount')
                                ->numeric(thousandsSeparator: ',')
                                ->suffix(' IQD')
                                ->label('Amount'),
                            Infolists\Components\IconEntry::make('is_winning')
                                ->boolean()
                                ->label('Winning'),
                            Infolists\Components\TextEntry::make('created_at')
                                ->dateTime()
                                ->label('Placed At'),
                        ])
                        ->columns(5)
                        ->columnSpanFull(),
                ])
                ->collapsible()
                ->visible(fn ($record) => $record->bids->count() > 0),

            Infolists\Components\Section::make('Sale Details')
                ->schema([
                    Infolists\Components\TextEntry::make('soldToUser.name')
                        ->label('Buyer'),
                    Infolists\Components\TextEntry::make('soldToUser.phone')
                        ->label('Buyer Phone'),
                    Infolists\Components\TextEntry::make('sold_at')
                        ->dateTime()
                        ->label('Sold At'),
                ])
                ->columns(3)
                ->visible(fn ($record) => $record->status === 'sold'),

            Infolists\Components\Section::make('AI Analysis')
                ->schema([
                    Infolists\Components\KeyValueEntry::make('ai_analysis')
                        ->label('')
                        ->columnSpanFull(),
                ])
                ->collapsible()
                ->visible(fn ($record) => !empty($record->ai_analysis)),

            Infolists\Components\Section::make('Timestamps')
                ->schema([
                    Infolists\Components\TextEntry::make('created_at')
                        ->dateTime(),
                    Infolists\Components\TextEntry::make('updated_at')
                        ->dateTime(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\ImageColumn::make('primary_image')
                    ->label('Image')
                    ->circular()
                    ->getStateUsing(fn (Listing $record) => $record->images->first()?->thumbnail_url ?? $record->images->first()?->image_url)
                    ->defaultImageUrl('https://ui-avatars.com/api/?name=N&background=e2e8f0&color=94a3b8'),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(25)
                    ->tooltip(fn (Listing $record) => $record->title)
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Seller')
                    ->description(fn (Listing $record) => $record->user?->phone)
                    ->searchable(),

                Tables\Columns\TextColumn::make('category.name_en')
                    ->label('Category')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('city.name_en')
                    ->label('City')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('price')
                    ->label('Price (IQD)')
                    ->numeric(thousandsSeparator: ',')
                    ->sortable()
                    ->color('success')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('sell_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'direct_buy' => 'success',
                        'bid' => 'warning',
                        'both' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'direct_buy' => 'Buy Now',
                        'bid' => 'Auction',
                        'both' => 'Both',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending_review' => 'warning',
                        'sold' => 'info',
                        'expired' => 'gray',
                        'removed' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('bids_count')
                    ->counts('bids')
                    ->label('Bids')
                    ->sortable()
                    ->toggleable()
                    ->alignCenter(),

                Tables\Columns\IconColumn::make('is_featured')
                    ->boolean()
                    ->label('Featured')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('view_count')
                    ->label('Views')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending_review' => 'Pending Review',
                        'active' => 'Active',
                        'sold' => 'Sold',
                        'expired' => 'Expired',
                        'removed' => 'Removed',
                    ]),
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
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('Created From'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Created Until'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('Featured'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->icon('heroicon-o-eye'),
                Tables\Actions\EditAction::make()
                    ->icon('heroicon-o-pencil'),
                Tables\Actions\Action::make('approve')
                    ->action(fn (Listing $record) => $record->update(['status' => 'active']))
                    ->requiresConfirmation()
                    ->modalHeading('Approve Listing')
                    ->modalDescription('Are you sure you want to approve this listing? It will become visible to all users.')
                    ->visible(fn (Listing $record) => $record->status === 'pending_review')
                    ->color('success')
                    ->icon('heroicon-o-check-circle'),
                Tables\Actions\Action::make('reject')
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->placeholder('Explain why this listing is being rejected...'),
                    ])
                    ->action(fn (Listing $record, array $data) => $record->update([
                        'status' => 'removed',
                    ]))
                    ->requiresConfirmation()
                    ->modalHeading('Reject Listing')
                    ->visible(fn (Listing $record) => in_array($record->status, ['pending_review', 'active']))
                    ->color('danger')
                    ->icon('heroicon-o-x-circle'),
                Tables\Actions\Action::make('feature')
                    ->action(fn (Listing $record) => $record->update(['is_featured' => !$record->is_featured]))
                    ->label(fn (Listing $record) => $record->is_featured ? 'Unfeature' : 'Feature')
                    ->icon(fn (Listing $record) => $record->is_featured ? 'heroicon-o-star' : 'heroicon-s-star')
                    ->color('warning')
                    ->requiresConfirmation(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('approve_selected')
                        ->label('Approve Selected')
                        ->action(fn ($records) => $records->each(fn ($record) => $record->update(['status' => 'active'])))
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->color('success')
                        ->icon('heroicon-o-check-circle'),
                    Tables\Actions\BulkAction::make('reject_selected')
                        ->label('Reject Selected')
                        ->action(fn ($records) => $records->each(fn ($record) => $record->update(['status' => 'removed'])))
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->color('danger')
                        ->icon('heroicon-o-x-circle'),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->poll('30s');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListListings::route('/'),
            'edit' => Pages\EditListing::route('/{record}/edit'),
            'view' => Pages\ViewListing::route('/{record}'),
        ];
    }
}
