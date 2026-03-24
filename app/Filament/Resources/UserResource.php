<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Users';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'primary';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('User Information')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(100),
                    Forms\Components\TextInput::make('phone')
                        ->disabled()
                        ->helperText('Phone number cannot be changed'),
                    Forms\Components\Select::make('city_id')
                        ->relationship('city', 'name_en')
                        ->searchable()
                        ->preload()
                        ->native(false),
                    Forms\Components\Select::make('lang')
                        ->options([
                            'ku' => 'Kurdish (Sorani)',
                            'ar' => 'Arabic',
                            'en' => 'English',
                        ])
                        ->native(false),
                ])
                ->columns(2),

            Forms\Components\Section::make('Status & Trust')
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            'active' => 'Active',
                            'suspended' => 'Suspended',
                            'banned' => 'Banned',
                        ])
                        ->required()
                        ->native(false),
                    Forms\Components\TextInput::make('trust_score')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('/100'),
                    Forms\Components\Toggle::make('is_verified')
                        ->label('Verified User'),
                    Forms\Components\Toggle::make('is_shop')
                        ->label('Shop Account'),
                ])
                ->columns(2),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('User Profile')
                ->schema([
                    Infolists\Components\ImageEntry::make('avatar_url')
                        ->label('Avatar')
                        ->circular()
                        ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->name ?? 'U') . '&background=1B6B4A&color=fff'),
                    Infolists\Components\TextEntry::make('id')
                        ->label('User ID'),
                    Infolists\Components\TextEntry::make('name')
                        ->weight('bold')
                        ->size('lg'),
                    Infolists\Components\TextEntry::make('phone')
                        ->icon('heroicon-o-phone'),
                    Infolists\Components\TextEntry::make('city.name_en')
                        ->label('City')
                        ->icon('heroicon-o-map-pin'),
                    Infolists\Components\TextEntry::make('lang')
                        ->label('Language')
                        ->formatStateUsing(fn ($state) => match ($state) {
                            'ku' => 'Kurdish (Sorani)',
                            'ar' => 'Arabic',
                            'en' => 'English',
                            default => $state,
                        }),
                    Infolists\Components\TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'active' => 'success',
                            'suspended' => 'warning',
                            'banned' => 'danger',
                            default => 'gray',
                        }),
                    Infolists\Components\TextEntry::make('trust_score')
                        ->label('Trust Score')
                        ->suffix('/100')
                        ->badge()
                        ->color(fn ($state): string => match (true) {
                            $state >= 70 => 'success',
                            $state >= 40 => 'warning',
                            default => 'danger',
                        }),
                    Infolists\Components\IconEntry::make('is_verified')
                        ->boolean()
                        ->label('Verified'),
                    Infolists\Components\IconEntry::make('is_shop')
                        ->boolean()
                        ->label('Shop Account'),
                    Infolists\Components\TextEntry::make('total_sales')
                        ->label('Total Sales'),
                    Infolists\Components\TextEntry::make('created_at')
                        ->dateTime()
                        ->label('Joined'),
                ])
                ->columns(4),

            Infolists\Components\Section::make('Listings')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('listings')
                        ->schema([
                            Infolists\Components\TextEntry::make('title')
                                ->limit(25),
                            Infolists\Components\TextEntry::make('status')
                                ->badge()
                                ->color(fn (string $state): string => match ($state) {
                                    'active' => 'success',
                                    'pending_review' => 'warning',
                                    'sold' => 'info',
                                    default => 'gray',
                                }),
                            Infolists\Components\TextEntry::make('price')
                                ->numeric(thousandsSeparator: ',')
                                ->suffix(' IQD'),
                            Infolists\Components\TextEntry::make('created_at')
                                ->dateTime('M d, Y'),
                        ])
                        ->columns(4)
                        ->columnSpanFull(),
                ])
                ->collapsible(),

            Infolists\Components\Section::make('Bid History')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('bids')
                        ->schema([
                            Infolists\Components\TextEntry::make('listing.title')
                                ->label('Listing')
                                ->limit(25),
                            Infolists\Components\TextEntry::make('amount')
                                ->numeric(thousandsSeparator: ',')
                                ->suffix(' IQD'),
                            Infolists\Components\IconEntry::make('is_winning')
                                ->boolean()
                                ->label('Winning'),
                            Infolists\Components\TextEntry::make('created_at')
                                ->dateTime('M d, Y'),
                        ])
                        ->columns(4)
                        ->columnSpanFull(),
                ])
                ->collapsible(),

            Infolists\Components\Section::make('Reviews Received')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('receivedReviews')
                        ->schema([
                            Infolists\Components\TextEntry::make('reviewer.name')
                                ->label('From'),
                            Infolists\Components\TextEntry::make('rating')
                                ->label('Rating')
                                ->suffix('/5'),
                            Infolists\Components\TextEntry::make('comment')
                                ->limit(40),
                            Infolists\Components\TextEntry::make('created_at')
                                ->dateTime('M d, Y'),
                        ])
                        ->columns(4)
                        ->columnSpanFull(),
                ])
                ->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\ImageColumn::make('avatar_url')
                    ->label('Avatar')
                    ->circular()
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->name ?? 'U') . '&background=1B6B4A&color=fff'),

                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('phone')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-o-phone'),

                Tables\Columns\TextColumn::make('city.name_en')
                    ->label('City')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('trust_score')
                    ->label('Trust')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state): string => match (true) {
                        $state >= 70 => 'success',
                        $state >= 40 => 'warning',
                        default => 'danger',
                    })
                    ->suffix('/100'),

                Tables\Columns\TextColumn::make('listings_count')
                    ->counts('listings')
                    ->label('Listings')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\IconColumn::make('is_verified')
                    ->boolean()
                    ->label('Verified')
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-x-mark')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\IconColumn::make('is_shop')
                    ->boolean()
                    ->label('Shop')
                    ->trueIcon('heroicon-o-building-storefront')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('primary')
                    ->falseColor('gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'suspended' => 'warning',
                        'banned' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('total_sales')
                    ->label('Sales')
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
                        'active' => 'Active',
                        'suspended' => 'Suspended',
                        'banned' => 'Banned',
                    ]),
                Tables\Filters\SelectFilter::make('city_id')
                    ->label('City')
                    ->relationship('city', 'name_en')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TernaryFilter::make('is_verified')
                    ->label('Verified'),
                Tables\Filters\TernaryFilter::make('is_shop')
                    ->label('Shop Account'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->icon('heroicon-o-eye'),
                Tables\Actions\EditAction::make()
                    ->icon('heroicon-o-pencil'),
                Tables\Actions\Action::make('ban')
                    ->action(fn (User $record) => $record->update(['status' => 'banned']))
                    ->requiresConfirmation()
                    ->modalHeading('Ban User')
                    ->modalDescription('Are you sure you want to ban this user? They will not be able to access the app.')
                    ->color('danger')
                    ->icon('heroicon-o-no-symbol')
                    ->visible(fn (User $record) => $record->status !== 'banned'),
                Tables\Actions\Action::make('suspend')
                    ->action(fn (User $record) => $record->update(['status' => 'suspended']))
                    ->requiresConfirmation()
                    ->modalHeading('Suspend User')
                    ->color('warning')
                    ->icon('heroicon-o-pause-circle')
                    ->visible(fn (User $record) => $record->status === 'active'),
                Tables\Actions\Action::make('activate')
                    ->action(fn (User $record) => $record->update(['status' => 'active']))
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (User $record) => $record->status !== 'active'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('ban_selected')
                        ->label('Ban Selected')
                        ->action(fn ($records) => $records->each(fn ($record) => $record->update(['status' => 'banned'])))
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->color('danger')
                        ->icon('heroicon-o-no-symbol'),
                    Tables\Actions\BulkAction::make('activate_selected')
                        ->label('Activate Selected')
                        ->action(fn ($records) => $records->each(fn ($record) => $record->update(['status' => 'active'])))
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->color('success')
                        ->icon('heroicon-o-check-circle'),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
            'view' => Pages\ViewUser::route('/{record}'),
        ];
    }
}
