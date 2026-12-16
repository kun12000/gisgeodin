<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Http;

class GeoServerStatusWidget extends Widget
{
    protected static string $view = 'filament.widgets.geo-server-status-widget';
    protected int | string | array $columnSpan = 'full';
    protected static ?int $sort = 2;

    public bool $isOnline = false;
    public string $version = '-';
    public string $url = '';

    public function mount(): void
    {
        $this->url = rtrim(config('geoserver.url'), '/');

        try {
            $response = Http::timeout(5)->get($this->url . '/web/');
            $this->isOnline = $response->successful();

            // Coba ambil versi dari endpoint GeoServer
            $manifestRes = Http::timeout(5)
                ->withBasicAuth(config('geoserver.user'), config('geoserver.pass'))
                ->get($this->url . '/rest/about/version.json');

            if ($manifestRes->successful()) {
                $data = $manifestRes->json();
                $this->version = $data['about']['resource'][0]['Version'] ?? '-';
            }
        } catch (\Exception $e) {
            $this->isOnline = false;
        }
    }

    public function refresh(): void
    {
        $this->mount();
    }
}