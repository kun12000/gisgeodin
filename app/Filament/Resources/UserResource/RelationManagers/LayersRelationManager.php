<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use App\Models\Layer;

class LayersRelationManager extends RelationManager
{
    protected static string $relationship = 'layers';

    /**
     * Mengatur query dasar relasi agar tidak mengambil kolom JSON pada tabel utama.
     * Ini mencegah error: could not identify an equality operator for type json di PostgreSQL
     */
    protected function getRelationshipQuery(): Builder
    {
        return parent::getRelationshipQuery()->select([
            'layers.id',
            'layers.name',
            'layers.title',
            'layers.workspace',
            'layers.datastore',
            'layers.is_published',
            'layers.created_at',
            'layers.updated_at',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->disabled()
                    ->label('Nama Layer'),

                Forms\Components\Select::make('allowed_columns')
                    ->label('Atribut yang Diizinkan (Viewer)')
                    ->multiple()
                    ->options(function ($record) {
                        if (!$record) return [];
                        $columns = Schema::getColumnListing($record->name);
                        return array_combine($columns, $columns);
                    })
                    ->helperText('Pilih kolom yang boleh dilihat oleh user ini.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Layer')
                    ->searchable(),
                Tables\Columns\TextColumn::make('allowed_columns')
                    ->label('Akses Atribut')
                    ->badge()
                    ->separator(','),
            ])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->recordSelectOptionsQuery(fn (Builder $query) => $query->select('layers.id', 'layers.title', 'layers.name'))
                    ->preloadRecordSelect()
                    ->form(fn (Tables\Actions\AttachAction $action): array => [
                        $action->getRecordSelect(),

                        Forms\Components\Select::make('allowed_columns')
                            ->label('Pilih Atribut yang Diizinkan')
                            ->multiple()
                            ->live()
                            ->options(function (Get $get) {
                                $layerId = $get('recordId');

                                if (!$layerId) return [];

                                $layer = Layer::find($layerId);
                                if (!$layer) return [];

                                $columns = Schema::getColumnListing($layer->name);

                                if (empty($columns)) return [];

                                return array_combine($columns, $columns);
                            })
                            ->required(),
                    ])
                    // Gunakan using() untuk mengontrol penuh proses attach
                    // karena hook mutateRelationshipDataBeforeAttach tidak dipanggil di versi ini
                    ->using(function (array $data, string $model): void {
                        $allowedColumns = $data['allowed_columns'] ?? [];

                        // Encode array ke JSON string agar PostgreSQL menerimanya
                        $pivotData = [
                            'allowed_columns' => is_array($allowedColumns)
                                ? json_encode($allowedColumns)
                                : $allowedColumns,
                        ];

                        $this->getOwnerRecord()
                            ->layers()
                            ->attach($data['recordId'], $pivotData);
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->using(function ($record, array $data): void {
                        $allowedColumns = $data['allowed_columns'] ?? [];

                        $this->getOwnerRecord()
                            ->layers()
                            ->updateExistingPivot($record->id, [
                                'allowed_columns' => is_array($allowedColumns)
                                    ? json_encode($allowedColumns)
                                    : $allowedColumns,
                            ]);
                    }),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make(),
                ]),
            ]);
    }
}