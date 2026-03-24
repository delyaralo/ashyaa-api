<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReportResource\Pages;
use App\Models\Report;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReportResource extends Resource
{
    protected static ?string $model = Report::class;
    protected static ?string $navigationIcon = 'heroicon-o-flag';
    protected static ?string $navigationGroup = 'Users';
    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getModel()::where('status', 'pending')->count();
        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Report Information')
                ->schema([
                    Forms\Components\TextInput::make('reason')
                        ->disabled(),
                    Forms\Components\Textarea::make('description')
                        ->disabled()
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('evidence_url')
                        ->label('Evidence')
                        ->disabled()
                        ->url(),
                ])
                ->columns(2),

            Forms\Components\Section::make('Admin Action')
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            'pending' => 'Pending',
                            'reviewed' => 'Reviewed',
                            'resolved' => 'Resolved',
                            'dismissed' => 'Dismissed',
                        ])
                        ->required()
                        ->native(false),
                    Forms\Components\Textarea::make('admin_note')
                        ->label('Admin Note')
                        ->placeholder('Add a note about the resolution...')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Report Details')
                ->schema([
                    Infolists\Components\TextEntry::make('id')
                        ->label('Report ID'),
                    Infolists\Components\TextEntry::make('reason')
                        ->badge()
                        ->color('danger'),
                    Infolists\Components\TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'pending' => 'warning',
                            'reviewed' => 'info',
                            'resolved' => 'success',
                            'dismissed' => 'gray',
                            default => 'gray',
                        }),
                    Infolists\Components\TextEntry::make('created_at')
                        ->dateTime(),
                ])
                ->columns(4),

            Infolists\Components\Section::make('Description')
                ->schema([
                    Infolists\Components\TextEntry::make('description')
                        ->label('')
                        ->columnSpanFull(),
                    Infolists\Components\TextEntry::make('evidence_url')
                        ->label('Evidence URL')
                        ->url(fn ($state) => $state)
                        ->visible(fn ($record) => !empty($record->evidence_url)),
                ]),

            Infolists\Components\Section::make('Reporter')
                ->schema([
                    Infolists\Components\TextEntry::make('reporter.name')
                        ->label('Name'),
                    Infolists\Components\TextEntry::make('reporter.phone')
                        ->label('Phone'),
                ])
                ->columns(2),

            Infolists\Components\Section::make('Reported Listing')
                ->schema([
                    Infolists\Components\TextEntry::make('listing.title')
                        ->label('Listing Title'),
                    Infolists\Components\TextEntry::make('listing.user.name')
                        ->label('Listing Owner'),
                    Infolists\Components\TextEntry::make('listing.status')
                        ->badge()
                        ->label('Listing Status'),
                ])
                ->columns(3)
                ->visible(fn ($record) => $record->listing_id),

            Infolists\Components\Section::make('Reported User')
                ->schema([
                    Infolists\Components\TextEntry::make('reportedUser.name')
                        ->label('Name'),
                    Infolists\Components\TextEntry::make('reportedUser.phone')
                        ->label('Phone'),
                    Infolists\Components\TextEntry::make('reportedUser.status')
                        ->badge()
                        ->label('User Status'),
                ])
                ->columns(3)
                ->visible(fn ($record) => $record->reported_user_id),

            Infolists\Components\Section::make('Admin Resolution')
                ->schema([
                    Infolists\Components\TextEntry::make('admin_note')
                        ->label('Admin Note')
                        ->columnSpanFull()
                        ->default('No note added yet'),
                ])
                ->visible(fn ($record) => in_array($record->status, ['resolved', 'dismissed', 'reviewed'])),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('reporter.name')
                    ->label('Reporter')
                    ->description(fn (Report $record) => $record->reporter?->phone)
                    ->searchable(),

                Tables\Columns\TextColumn::make('listing.title')
                    ->label('Reported Listing')
                    ->limit(25)
                    ->tooltip(fn (Report $record) => $record->listing?->title)
                    ->searchable()
                    ->url(fn (Report $record) => $record->listing_id
                        ? route('filament.admin.resources.listings.view', ['record' => $record->listing_id])
                        : null)
                    ->color('primary'),

                Tables\Columns\TextColumn::make('reportedUser.name')
                    ->label('Reported User')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('reason')
                    ->badge()
                    ->color('danger'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'reviewed' => 'info',
                        'resolved' => 'success',
                        'dismissed' => 'gray',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('admin_note')
                    ->label('Admin Note')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'reviewed' => 'Reviewed',
                        'resolved' => 'Resolved',
                        'dismissed' => 'Dismissed',
                    ]),
                Tables\Filters\SelectFilter::make('reason')
                    ->options(fn () => Report::query()
                        ->distinct()
                        ->pluck('reason', 'reason')
                        ->toArray()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('resolve')
                    ->form([
                        Forms\Components\Textarea::make('admin_note')
                            ->label('Resolution Note')
                            ->required()
                            ->placeholder('Describe the resolution...'),
                    ])
                    ->action(fn (Report $record, array $data) => $record->update([
                        'status' => 'resolved',
                        'admin_note' => $data['admin_note'],
                    ]))
                    ->requiresConfirmation()
                    ->modalHeading('Resolve Report')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (Report $record) => in_array($record->status, ['pending', 'reviewed'])),

                Tables\Actions\Action::make('dismiss')
                    ->form([
                        Forms\Components\Textarea::make('admin_note')
                            ->label('Dismissal Reason')
                            ->placeholder('Why is this report being dismissed?'),
                    ])
                    ->action(fn (Report $record, array $data) => $record->update([
                        'status' => 'dismissed',
                        'admin_note' => $data['admin_note'] ?? null,
                    ]))
                    ->requiresConfirmation()
                    ->modalHeading('Dismiss Report')
                    ->color('gray')
                    ->icon('heroicon-o-x-circle')
                    ->visible(fn (Report $record) => in_array($record->status, ['pending', 'reviewed'])),

                Tables\Actions\Action::make('ban_user')
                    ->action(function (Report $record) {
                        if ($record->reported_user_id) {
                            $record->reportedUser->update(['status' => 'banned']);
                            $record->update(['status' => 'resolved', 'admin_note' => 'User was banned.']);
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Ban Reported User')
                    ->modalDescription('This will ban the reported user and resolve this report. Are you sure?')
                    ->color('danger')
                    ->icon('heroicon-o-no-symbol')
                    ->visible(fn (Report $record) => $record->reported_user_id && $record->status === 'pending'),

                Tables\Actions\Action::make('remove_listing')
                    ->action(function (Report $record) {
                        if ($record->listing_id) {
                            $record->listing->update(['status' => 'removed']);
                            $record->update(['status' => 'resolved', 'admin_note' => 'Listing was removed.']);
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Remove Reported Listing')
                    ->modalDescription('This will remove the reported listing and resolve this report. Are you sure?')
                    ->color('danger')
                    ->icon('heroicon-o-trash')
                    ->visible(fn (Report $record) => $record->listing_id && $record->status === 'pending'),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReports::route('/'),
            'edit' => Pages\EditReport::route('/{record}/edit'),
            'view' => Pages\ViewReport::route('/{record}'),
        ];
    }
}
