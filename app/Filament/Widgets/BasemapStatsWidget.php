<?php

namespace App\Filament\Widgets;

use App\Models\Basemap;
use App\Models\Layer;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BasemapStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total Basemap', Basemap::where('is_active', true)->count())
                ->description('Jumlah basemap aktif saat ini')
                ->descriptionIcon('heroicon-m-map')
                ->color('success'),

            Stat::make('Total Layer Published', Layer::where('is_published', true)->count())
                ->description('Layer aktif di GeoServer')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Total Layer unpublished', Layer::where('is_published', false)->count())
                ->description('Belum aktif di GeoServer')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
        ];
    }
}