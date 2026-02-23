<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ListingResource\Pages;
use App\Models\Listing;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ListingResource extends Resource
{
    protected static ?string $model = Listing::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->required()->maxLength(200),
            Forms\Components\Textarea::make('description')->required(),
            Forms\Components\Select::make('status')
                ->options([
                    'pending_review' => 'Pending Review',
                    'active' => 'Active',
                    'sold' => 'Sold',
                    'expired' => 'Expired',
                    'removed' => 'Removed',
                ])->required(),
            Forms\Components\Select::make('sell_type')
                ->options([
                    'direct_buy' => 'Direct Buy',
                    'bid' => 'Bid',
                    'both' => 'Both',
                ])->disabled(),
            Forms\Components\TextInput::make('price')->numeric()->prefix('IQD'),
            Forms\Components\Toggle::make('is_featured'),
            Forms\Components\KeyValue::make('ai_analysis')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('title')->searchable()->limit(30),
                Tables\Columns\TextColumn::make('user.name')->label('Seller'),
                Tables\Columns\TextColumn::make('category.name_en')->label('Category'),
                Tables\Columns\TextColumn::make('sell_type')->badge(),
                Tables\Columns\TextColumn::make('price')->money('IQD')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending_review' => 'warning',
                        'sold' => 'info',
                        'expired', 'removed' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('is_featured')->boolean(),
                Tables\Columns\TextColumn::make('view_count')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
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
                        'bid' => 'Bid',
                        'both' => 'Both',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('approve')
                    ->action(fn (Listing $record) => $record->update(['status' => 'active']))
                    ->requiresConfirmation()
                    ->visible(fn (Listing $record) => $record->status === 'pending_review')
                    ->color('success')
                    ->icon('heroicon-o-check'),
                Tables\Actions\Action::make('remove')
                    ->action(fn (Listing $record) => $record->update(['status' => 'removed']))
                    ->requiresConfirmation()
                    ->color('danger')
                    ->icon('heroicon-o-x-mark'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListListings::route('/'),
            'edit' => Pages\EditListing::route('/{record}/edit'),
        ];
    }
}
