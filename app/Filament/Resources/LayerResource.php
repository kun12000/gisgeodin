<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LayerResource\Pages;
use App\Models\Layer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Filament\Notifications\Notification;

class LayerResource extends Resource
{
    protected static ?string $model = Layer::class;

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationGroup = 'GIS Management';
    protected static ?string $modelLabel = 'Layer';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Layer')
                    ->description('Pastikan tabel sudah tersedia di database PostgreSQL/PostGIS Anda.')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Tabel (di PostGIS)')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('contoh: well_indonesia'),

                        Forms\Components\TextInput::make('title')
                            ->label('Judul Layer (Tampil di Web)')
                            ->required()
                            ->placeholder('contoh: Titik Sumur Indonesia'),

                        Forms\Components\TextInput::make('project')
                            ->label('Nama Project')
                            ->placeholder('contoh: Serpang')
                            ->helperText('Kelompokkan beberapa layer ke dalam satu nama project / folder.')
                            ->nullable(),

                        Forms\Components\Textarea::make('abstract')
                            ->label('Deskripsi / Abstrak')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Konfigurasi GeoServer')
                    ->schema([
                        Forms\Components\TextInput::make('workspace')
                            ->label('Workspace')
                            ->default(config('geoserver.workspace', 'webgis'))
                            ->required(),

                        Forms\Components\TextInput::make('datastore')
                            ->label('DataStore PostGIS')
                            ->default('geodb_postgis')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Visibilitas')
                    ->schema([
                        Forms\Components\Toggle::make('is_public')
                            ->label('Layer Publik (dapat dilihat tanpa login)')
                            ->helperText('Jika aktif, layer ini muncul di peta untuk pengunjung yang belum login.')
                            ->default(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul Layer')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('project')
                    ->label('Project')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Tabel')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_published')
                    ->label('Status GeoServer')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\IconColumn::make('is_public')
                    ->label('Publik')
                    ->boolean()
                    ->trueIcon('heroicon-o-globe-alt')
                    ->falseIcon('heroicon-o-lock-closed')
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('publish')
                    ->label('Publish WMS')
                    ->icon('heroicon-o-cloud-arrow-up')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn () => auth()->user()->hasRole('super_admin'))
                    ->hidden(fn (Layer $record) => $record->is_published)
                    ->action(fn (Layer $record) => static::publishToGeoserver($record)),

                Tables\Actions\Action::make('unpublish')
                    ->label('Unpublish')
                    ->icon('heroicon-o-cloud-arrow-down')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn () => auth()->user()->hasRole('super_admin'))
                    ->hidden(fn (Layer $record) => ! $record->is_published)
                    ->action(fn (Layer $record) => static::unpublishFromGeoserver($record)),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLayers::route('/'),
            'create' => Pages\CreateLayer::route('/create'),
            'edit'   => Pages\EditLayer::route('/{record}/edit'),
        ];
    }

    // ─── Private Helpers ──────────────────────────────────────────────────────

    private static function geoserverConfig(): array
    {
        return [
            'url'  => config('geoserver.url', 'http://localhost:8080/geoserver'),
            'user' => config('geoserver.user', 'admin'),
            'pass' => config('geoserver.pass', 'geoserver'),
        ];
    }

    private static function publishToGeoserver(Layer $record): void
    {
        ['url' => $url, 'user' => $user, 'pass' => $pass] = static::geoserverConfig();
        $endpoint = "{$url}/rest/workspaces/{$record->workspace}/datastores/{$record->datastore}/featuretypes?recalculate=attributes";

        try {
            $response = Http::timeout(10)
                ->withBasicAuth($user, $pass)
                ->asJson()
                ->post($endpoint, [
                    'featureType' => [
                        'name'             => $record->name,
                        'nativeName'       => $record->name,
                        'title'            => $record->title,
                        'abstract'         => $record->abstract,
                        'enabled'          => true,
                        'srs'              => 'EPSG:4326',
                        'projectionPolicy' => 'FORCE_DECLARED',
                    ],
                ]);

            if ($response->status() === 201 || $response->successful() || str_contains($response->body(), 'already exists')) {
                $record->update(['is_published' => true]);
                Cache::forget('geoserver_layers_frontend_' . $record->workspace);
                Cache::forget('map_monitor_layers');
                Notification::make()->title('Berhasil!')->success()->send();
            }
        } catch (\Exception $e) {
            Notification::make()->title('Gagal publish')->body($e->getMessage())->danger()->send();
        }
    }

    private static function unpublishFromGeoserver(Layer $record): void
    {
        ['url' => $url, 'user' => $user, 'pass' => $pass] = static::geoserverConfig();
        $endpoint = "{$url}/rest/workspaces/{$record->workspace}/datastores/{$record->datastore}/featuretypes/{$record->name}?recurse=true";

        try {
            $response = Http::timeout(10)->withBasicAuth($user, $pass)->delete($endpoint);

            if ($response->successful() || $response->status() === 404) {
                $record->update(['is_published' => false]);
                Cache::forget('geoserver_layers_frontend_' . $record->workspace);
                Cache::forget('map_monitor_layers');
                Notification::make()->title('Berhasil Dihapus')->success()->send();
            }
        } catch (\Exception $e) {
            Notification::make()->title('Gagal unpublish')->body($e->getMessage())->danger()->send();
        }
    }
}