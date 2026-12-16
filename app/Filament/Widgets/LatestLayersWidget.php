<?php

namespace App\Filament\Widgets;

use App\Models\Layer;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestLayersWidget extends BaseWidget
{
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Layer Terbaru';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Layer::query()->latest()->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Nama Layer')
                    ->searchable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Tabel')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('workspace')
                    ->label('Workspace')
                    ->badge()
                    ->color('blue'),

                Tables\Columns\IconColumn::make('is_published')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Ditambahkan')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->paginated(false);
    }
}