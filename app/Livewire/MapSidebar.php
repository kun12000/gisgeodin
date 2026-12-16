<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Models\Basemap;
use App\Models\Layer;

class MapSidebar extends Component
{
    private function workspace(): string
    {
        return (string) config('geoserver.workspace', 'webgis');
    }

    private function geoserverOwsUrl(): string
    {
        $baseUrl = rtrim((string) config('geoserver.url', 'http://localhost:8080/geoserver'), '/');
        return $baseUrl . '/ows';
    }

    /**
     * Mendapatkan daftar Basemap dari Database
     */
    public function getBasemapsProperty()
    {
        return Basemap::where('is_active', true)
            ->orderBy('order', 'asc')
            ->get();
    }

    /**
     * Mendapatkan status koneksi GeoServer (di-cache 5 menit)
     */
    public function getGeoserverOnlineProperty(): bool
    {
        return Cache::remember('geoserver_status_frontend', now()->addMinutes(5), function () {
            try {
                $baseUrl = rtrim(config('geoserver.url'), '/');
                $response = Http::timeout(5)->get($baseUrl . '/web/');
                return $response->successful();
            } catch (\Exception $e) {
                return false;
            }
        });
    }

    /**
     * Daftar layer dari GeoServer GetCapabilities (di-cache global per workspace).
     */
    private function getGeoserverCapabilitiesLayers(): array
    {
        $workspace = $this->workspace();
        $geoserverUrl = $this->geoserverOwsUrl();
        $cacheKey = 'geoserver_capabilities_layers_' . $workspace;

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $gsUser = config('geoserver.user');
            $gsPass = config('geoserver.pass');

            $response = Http::withBasicAuth($gsUser, $gsPass)
                ->timeout(10)
                ->get($geoserverUrl, [
                    'service' => 'WMS',
                    'version' => '1.1.1',
                    'request' => 'GetCapabilities',
                ]);

            if ($response->failed()) {
                return [];
            }

            $xml = @simplexml_load_string($response->body());
            if (!$xml || !isset($xml->Capability->Layer->Layer)) {
                return [];
            }

            $layers = [];
            foreach ($xml->Capability->Layer->Layer as $layer) {
                $fullName = (string) $layer->Name;
                if (!str_contains($fullName, $workspace . ':')) {
                    continue;
                }
                $technicalName = str_replace($workspace . ':', '', $fullName);
                $layers[] = [
                    'id' => $fullName,
                    'name' => $technicalName,
                ];
            }

            if (!empty($layers)) {
                Cache::put($cacheKey, $layers, now()->addHour());
            }

            return $layers;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Mendapatkan daftar Layer dari GeoServer dengan Cache
     */
    public function getLayersProperty()
    {
        $user = auth()->user();
        $userId = auth()->id() ?? 'guest';
        $workspace = $this->workspace();
        $cacheKey = 'geoserver_layers_frontend_' . $workspace . '_' . $userId;

        return Cache::remember($cacheKey, now()->addHours(2), function () use ($user, $workspace) {
            try {
                if (!$user) {
                    $dbLayers = Layer::where('is_public', true)->get()->keyBy('name');
                } elseif ($user->hasAnyRole(['super_admin', 'admin'])) {
                    $dbLayers = Layer::all()->keyBy('name');
                } else {
                    $dbLayers = $user->layers()->get()->keyBy('name');
                }

                $allLayers = [];
                foreach ($this->getGeoserverCapabilitiesLayers() as $capLayer) {
                    $technicalName = $capLayer['name'];
                    if (!$dbLayers->has($technicalName)) {
                        continue;
                    }

                    $dbLayer = $dbLayers->get($technicalName);
                    $allLayers[] = [
                        'id' => $capLayer['id'],
                        'name' => $technicalName,
                        'title' => $dbLayer->title ?? ucwords(str_replace(['_', '-'], ' ', $technicalName)),
                        'workspace' => $workspace,
                        'project' => $dbLayer->project,
                        'checked' => false,
                        'opacity' => 100,
                    ];
                }

                return $allLayers;
            } catch (\Exception $e) {
                return [];
            }
        });
    }

    /**
     * Merender view dengan data yang sudah di-cache
     */
    public function render()
    {
        return view('livewire.map-sidebar', [
            'serverLayers' => $this->layers,
            'basemapGallery' => $this->basemaps,
            'geoserverOnline' => $this->geoserverOnline,
        ]);
    }
}