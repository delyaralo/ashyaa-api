<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Category Names')
                ->description('Provide the category name in all three languages')
                ->schema([
                    Forms\Components\TextInput::make('name_ku')
                        ->label('Name (Kurdish)')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('ناوی کاتیگۆری'),
                    Forms\Components\TextInput::make('name_ar')
                        ->label('Name (Arabic)')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('اسم الفئة'),
                    Forms\Components\TextInput::make('name_en')
                        ->label('Name (English)')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('Category name'),
                ])
                ->columns(3),

            Forms\Components\Section::make('Settings')
                ->schema([
                    Forms\Components\TextInput::make('icon')
                        ->required()
                        ->maxLength(10)
                        ->label('Icon (Emoji)')
                        ->placeholder('e.g., 📱')
                        ->helperText('Use an emoji as the category icon'),
                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->alphaDash()
                        ->helperText('URL-friendly identifier'),
                    Forms\Components\Select::make('parent_id')
                        ->label('Parent Category')
                        ->relationship('parent', 'name_en')
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->native(false)
                        ->helperText('Leave empty for top-level category'),
                    Forms\Components\TextInput::make('sort_order')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->helperText('Lower numbers appear first'),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->helperText('Inactive categories are hidden from users'),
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

                Tables\Columns\TextColumn::make('icon')
                    ->label('Icon')
                    ->alignCenter()
                    ->size('lg'),

                Tables\Columns\TextColumn::make('name_ku')
                    ->label('Kurdish')
                    ->searchable(),

                Tables\Columns\TextColumn::make('name_ar')
                    ->label('Arabic')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('name_en')
                    ->label('English')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('slug')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('parent.name_en')
                    ->label('Parent')
                    ->default('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('listings_count')
                    ->counts('listings')
                    ->label('Listings')
                    ->sortable()
                    ->alignCenter()
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active')
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active Status'),
                Tables\Filters\SelectFilter::make('parent_id')
                    ->label('Parent Category')
                    ->relationship('parent', 'name_en')
                    ->searchable()
                    ->preload()
                    ->nullable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('toggle_active')
                    ->action(fn (Category $record) => $record->update(['is_active' => !$record->is_active]))
                    ->label(fn (Category $record) => $record->is_active ? 'Deactivate' : 'Activate')
                    ->icon(fn (Category $record) => $record->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                    ->color(fn (Category $record) => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
