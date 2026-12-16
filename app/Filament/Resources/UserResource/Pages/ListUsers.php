<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Pengguna')
                ->icon('heroicon-o-user-plus')
                // Memastikan tombol tambah juga hanya muncul untuk super_admin
                ->visible(fn () => auth()->user()->hasRole('super_admin')),
        ];
    }

    public function getTabs(): array
    {
        // Proteksi: Jika bukan super_admin, jangan tampilkan tabs
        if (!auth()->user()->hasRole('super_admin')) {
            return [];
        }

        return [
            'all' => Tab::make('Semua')
                ->icon('heroicon-m-users'),

            'active' => Tab::make('Aktif')
                ->icon('heroicon-m-check-circle')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', 'active'))
                ->badge(\App\Models\User::where('status', 'active')->count()),

            'inactive' => Tab::make('Tidak Aktif')
                ->icon('heroicon-m-pause-circle')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', 'inactive')),

            'suspended' => Tab::make('Ditangguhkan')
                ->icon('heroicon-m-no-symbol')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', 'suspended'))
                ->badge(\App\Models\User::where('status', 'suspended')->count())
                ->badgeColor('danger'),
        ];
    }
}