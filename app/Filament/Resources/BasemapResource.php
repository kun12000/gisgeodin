<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BasemapResource\Pages;
use App\Filament\Resources\BasemapResource\RelationManagers;
use App\Models\Basemap;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\ToggleColumn;

class BasemapResource extends Resource
{
    protected static ?string $model = Basemap::class;
    protected static ?string $navigationGroup = 'GIS Management';
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->required(),
                Forms\Components\TextInput::make('url')->required()->placeholder('https://{s}.tile.osm...'),
                Forms\Components\FileUpload::make('thumbnail')
                    ->image()
                    ->disk('public')
                    ->directory('thumbnails')
                    ->visibility('public')
                    ->preserveFilenames()
                    ->previewable(true),
                Forms\Components\Toggle::make('is_active')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumbnail')
                    ->disk('public')
                    ->square(),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Nama Basemap'),

                TextColumn::make('url')
                    ->limit(50)
                    ->label('URL Tile Layer'),

                ToggleColumn::make('is_active')
                    ->label('Status')
                     ->visible(fn () => auth()->user()->hasRole('super_admin'))
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListBasemaps::route('/'),
            'create' => Pages\CreateBasemap::route('/create'),
            'edit'   => Pages\EditBasemap::route('/{record}/edit'),
        ];
    }
}