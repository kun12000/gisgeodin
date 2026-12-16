<?php

namespace App\Filament\Resources\BasemapResource\Pages;

use App\Filament\Resources\BasemapResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBasemap extends EditRecord
{
    protected static string $resource = BasemapResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
