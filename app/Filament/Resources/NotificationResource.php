<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NotificationResource\Pages;
use App\Models\Notification;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NotificationResource extends Resource
{
    protected static ?string $model = Notification::class;
    protected static ?string $navigationIcon = 'heroicon-o-bell';
    protected static ?string $navigationGroup = 'Communication';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Notification Details')
                ->schema([
                    Forms\Components\Select::make('user_id')
                        ->label('Recipient')
                        ->relationship('user', 'name')
                        ->getOptionLabelFromRecordUsing(fn (User $record) => "{$record->name} ({$record->phone})")
                        ->searchable(['name', 'phone'])
                        ->preload()
                        ->nullable()
                        ->helperText('Leave empty to broadcast to all users'),

                    Forms\Components\Select::make('type')
                        ->options([
                            'general' => 'General',
                            'listing' => 'Listing Update',
                            'bid' => 'Bid Update',
                            'sale' => 'Sale',
                            'report' => 'Report',
                            'system' => 'System',
                            'promotion' => 'Promotion',
                        ])
                        ->required()
                        ->default('general')
                        ->native(false),

                    Forms\Components\TextInput::make('title')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('body')
                        ->required()
                        ->rows(3)
                        ->columnSpanFull(),

                    Forms\Components\KeyValue::make('data')
                        ->label('Extra Data (JSON)')
                        ->columnSpanFull()
                        ->addActionLabel('Add Field'),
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
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (Notification $record) => $record->user?->phone)
                    ->searchable()
                    ->default('Broadcast'),

                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'general' => 'primary',
                        'listing' => 'info',
                        'bid' => 'warning',
                        'sale' => 'success',
                        'report' => 'danger',
                        'system' => 'gray',
                        'promotion' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('body')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('read_status')
                    ->label('Read')
                    ->getStateUsing(fn (Notification $record) => $record->read_at !== null)
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('warning'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'general' => 'General',
                        'listing' => 'Listing',
                        'bid' => 'Bid',
                        'sale' => 'Sale',
                        'report' => 'Report',
                        'system' => 'System',
                        'promotion' => 'Promotion',
                    ]),
                Tables\Filters\TernaryFilter::make('read')
                    ->label('Read Status')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('read_at'),
                        false: fn ($query) => $query->whereNull('read_at'),
                    ),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('resend')
                    ->action(function (Notification $record) {
                        Notification::create([
                            'user_id' => $record->user_id,
                            'type' => $record->type,
                            'title' => $record->title,
                            'body' => $record->body,
                            'data' => $record->data,
                        ]);
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Resend Notification')
                    ->modalDescription('This will create a duplicate notification for the same user.')
                    ->color('info')
                    ->icon('heroicon-o-arrow-path'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNotifications::route('/'),
            'create' => Pages\CreateNotification::route('/create'),
            'view' => Pages\ViewNotification::route('/{record}'),
        ];
    }
}
