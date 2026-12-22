<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Layer;
use App\Services\MapLayerService;
use App\Services\CqlFilterService;
use App\Services\ExportService;
use App\Http\Requests\UpdateWfsRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

class MapController extends Controller
{
    protected $layerService;
    protected $cqlService;
    protected $exportService;

    public function __construct(MapLayerService $layerService, CqlFilterService $cqlService, ExportService $exportService)
    {
        $this->layerService = $layerService;
        $this->cqlService = $cqlService;
        $this->exportService = $exportService;
    }

    /** Aturan akses layer: publik, admin, atau user yang ditugaskan. */
    private function canSeeLayer(string $layerId): bool
    {
        [$ws, $name] = array_pad(explode(':', $layerId, 2), 2, null);
        if ($name === null || strcasecmp($ws, (string) config('geoserver.workspace')) !== 0) {
            return false;
        }
        $layer = Layer::where('name', $name)->first();
        if (!$layer) return false;
        if ($layer->is_public) return true;
        $user = auth()->user();
        if (!$user) return false;

        return $user->hasAnyRole(['super_admin', 'admin'])
            || $layer->users()->where('users.id', $user->id)->exists();
    }

    /** Buang atribut yang tidak diizinkan dari respons GeoServer. */
    private function filterProperties(?array $json, string $layerId): array
    {
        $allowed = $this->layerService->getAllowedColumns(
            $this->layerService->getTableName($layerId), auth()->user()
        ) ?? [];
        $json ??= ['features' => []];
        if (!in_array('*', $allowed)) {
            foreach ($json['features'] ?? [] as $i => $feature) {
                if (!isset($feature['properties'])) continue;
                $json['features'][$i]['properties'] = array_intersect_key(
                    $feature['properties'] ?? [], array_flip($allowed)
                );
            }
        }
        return $json;
    }

    public function index()
    {
        return view('frontend.map');
    }

    /**
     * API: Mengambil data tabel (Attribute Table)
     */
    public function getTableData(Request $request)
    {
        $layerId   = $request->query('layer', '');
        $search    = $request->query('search', '');
        $page      = $request->query('page', 1);
        $cqlFilter = $request->query('cql_filter', '');
        $user      = auth()->user();

        $meta = [];
        $query = $this->layerService->buildQuery($layerId, $cqlFilter, $search, $user, $meta);

        if (!$query) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $query->addSelect(DB::raw("ST_X(ST_Centroid(geom)) as lng, ST_Y(ST_Centroid(geom)) as lat"));

        if ($meta['idCol']) {
            $query->orderBy($meta['idCol'], 'asc');
        }

        $data = $query->paginate(50, ['*'], 'page', $page);

        return response()->json([
            'items'    => $data->items(),
            'total'    => $data->total(),
            'lastPage' => $data->lastPage(),
        ]);
    }

    /**
     * API: Mengambil detail 1 baris (Popup/Identifikasi)
     */
    public function getFeatureById(Request $request)
    {
        $layerId = $request->query('layer', '');
        $id      = $request->query('id', '');
        $user    = auth()->user();

        $tableName = $this->layerService->getTableName($layerId);
        $allowedCols = $this->layerService->getAllowedColumns($tableName, $user);

        if (!$allowedCols) {
            return response()->json(null, 403);
        }

        $dbColumns  = Schema::getColumnListing($tableName);
        $selectCols = in_array('*', $allowedCols)
            ? array_filter($dbColumns, fn($c) => !in_array(strtolower($c), ['geom', 'geometry']))
            : array_intersect($dbColumns, $allowedCols);

        $idCol = in_array('gid', $dbColumns) ? 'gid' : (in_array('id', $dbColumns) ? 'id' : 'id');

        $data = DB::table($tableName)
            ->select($selectCols)
            ->addSelect(DB::raw("ST_X(ST_Centroid(geom)) as lng, ST_Y(ST_Centroid(geom)) as lat"))
            ->where($idCol, $id)
            ->first();

        return response()->json($data);
    }

    /**
     * Proxy WFS-T: Update data atribut (Hanya Admin)
     */
    public function updateWfs(UpdateWfsRequest $request)
    {
        try {
            $validated = $request->validated();

            $baseUrl   = rtrim(config('geoserver.url'), '/');
            $workspace = config('geoserver.workspace');
            $user      = config('geoserver.user');
            $pass      = config('geoserver.pass');

            $geoserverWfsUrl = $baseUrl . '/' . $workspace . '/ows';
            $val = htmlspecialchars($validated['value']);

            $wfstBody = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<wfs:Transaction service="WFS" version="1.1.0" 
    xmlns:wfs="http://www.opengis.net/wfs" 
    xmlns:ogc="http://www.opengis.net/ogc">
    <wfs:Update typeName="{$validated['layerId']}">
        <wfs:Property>
            <wfs:Name>{$validated['column']}</wfs:Name>
            <wfs:Value>{$val}</wfs:Value>
        </wfs:Property>
        <ogc:Filter>
            <ogc:FeatureId fid="{$validated['featureId']}"/>
        </ogc:Filter>
    </wfs:Update>
</wfs:Transaction>
XML;

            $response = Http::withBasicAuth($user, $pass)
                ->withBody($wfstBody, 'text/xml')
                ->post($geoserverWfsUrl);

            if ($response->successful() && !str_contains($response->body(), 'ExceptionReport')) {
                return response()->json(['status' => 'success']);
            }

            return response()->json(['status' => 'error', 'message' => 'GeoServer WFS-T Error'], 500);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Export CSV (Sesuai Izin Atribut)
     */
    public function exportData(Request $request)
    {
        $layerId   = $request->query('layer', '');
        $search    = $request->query('search', '');
        $cqlFilter = $request->query('cql_filter', '');
        $user      = auth()->user();

        $meta = [];
        $query = $this->layerService->buildQuery($layerId, $cqlFilter, $search, $user, $meta);

        if (!$query) {
            abort(403);
        }

        $fileName = $meta['tableName'] . '_export_' . date('Ymd_His') . '.csv';

        return $this->exportService->exportToCsv($query, $meta['selectCols'], $fileName);
    }

    public function exportGeoJson(Request $request)
    {
        set_time_limit(0);
        
        $layerId   = $request->query('layer', '');
        $search    = $request->query('search', '');
        $cqlFilter = $request->query('cql_filter', '');
        $user      = auth()->user();

        $meta = [];
        $query = $this->layerService->buildQuery($layerId, $cqlFilter, $search, $user, $meta);

        if (!$query) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $geomCol = collect($meta['dbColumns'])->first(fn($c) => in_array(strtolower($c), ['geom', 'geometry', 'shape']));
        if (!$geomCol) {
            return response()->json(['error' => 'Table does not contain spatial geometry data'], 400);
        }

        $fileName = $meta['tableName'] . '_' . date('Ymd_His') . '.geojson';

        return $this->exportService->exportToGeoJson($query, $meta['selectCols'], $meta['dbColumns'], $fileName);
    }

    /**
     * API: Menormalisasi CQL Filter agar nama kolom sesuai dengan database (case-insensitive)
     * Digunakan oleh frontend sebelum mengirim CQL ke GeoServer WMS.
     */
    public function normalizeCql(Request $request)
    {
        $layerId   = $request->query('layer', '');
        $cqlFilter = $request->query('cql_filter', '');

        $tableName = $this->layerService->getTableName($layerId);
        $layer = $this->layerService->getLayerByName($tableName);

        if (!$layer) {
            return response()->json(['cql_filter' => $cqlFilter]);
        }

        $dbColumns = Schema::getColumnListing($tableName);

        if (empty($dbColumns)) {
            return response()->json(['cql_filter' => $cqlFilter]);
        }

        $normalized = $this->cqlService->normalize($cqlFilter, $dbColumns);

        return response()->json(['cql_filter' => $normalized]);
    }

    /**
     * Proxy: GetFeatureInfo dari GeoServer (Identifikasi fitur klik peta)
     * Mencegah eksposur URL GeoServer langsung ke browser.
     */
    public function proxyIdentify(Request $request)
    {
        $layerId = $request->query('layer', '');
        $bbox    = $request->query('bbox', '');
        $width   = $request->query('width', 256);
        $height  = $request->query('height', 256);
        $x       = $request->query('x', 0);
        $y       = $request->query('y', 0);
        $srs     = $request->query('srs', 'EPSG:4326');
        $cqlFilter = $request->query('cql_filter', '');

        abort_unless($this->canSeeLayer((string) $layerId), 403);

        $baseUrl   = rtrim(config('geoserver.url'), '/');
        $workspace = config('geoserver.workspace');
        $gsUser    = config('geoserver.user');
        $gsPass    = config('geoserver.pass');

        $params = [
            'SERVICE'       => 'WMS',
            'VERSION'       => '1.1.1',
            'REQUEST'       => 'GetFeatureInfo',
            'LAYERS'        => $layerId,
            'QUERY_LAYERS'  => $layerId,
            'INFO_FORMAT'   => 'application/json',
            'X'             => $x,
            'Y'             => $y,
            'SRS'           => $srs,
            'WIDTH'         => $width,
            'HEIGHT'        => $height,
            'BBOX'          => $bbox,
        ];

        if (!empty($cqlFilter)) {
            $params['CQL_FILTER'] = $cqlFilter;
        }

        try {
            $response = Http::withBasicAuth($gsUser, $gsPass)
                ->timeout(10)
                ->get($baseUrl . '/' . $workspace . '/wms', $params);

            if ($response->failed()) {
                return response()->json(['features' => []], 200);
            }

            return response()->json($this->filterProperties($response->json(), $layerId));
        } catch (\Exception $e) {
            return response()->json(['features' => []], 200);
        }
    }

    /**
     * Proxy: WFS GetFeature dari GeoServer (Geometri fitur untuk zoom/popup)
     * Mencegah eksposur URL GeoServer dan mem-bypass column-level ACL.
     */
    public function proxyGetFeature(Request $request)
    {
        $layerId   = $request->query('layer', '');
        $featureId = $request->query('featureId', '');

        abort_unless($this->canSeeLayer((string) $layerId), 403);
        // featureID harus milik layer yang sama
        $pattern = '/^' . preg_quote($this->layerService->getTableName($layerId), '/') . '\.[A-Za-z0-9_-]+$/';
        abort_unless(preg_match($pattern, (string) $featureId) === 1, 403);

        $baseUrl   = rtrim(config('geoserver.url'), '/');
        $workspace = config('geoserver.workspace');
        $gsUser    = config('geoserver.user');
        $gsPass    = config('geoserver.pass');

        $params = [
            'service'      => 'WFS',
            'version'      => '1.0.0',
            'request'      => 'GetFeature',
            'typeName'     => $layerId,
            'featureID'    => $featureId,
            'outputFormat' => 'application/json',
        ];

        try {
            $response = Http::withBasicAuth($gsUser, $gsPass)
                ->timeout(10)
                ->get($baseUrl . '/' . $workspace . '/ows', $params);

            if ($response->failed()) {
                return response()->json(['features' => []], 200);
            }

            return response()->json($this->filterProperties($response->json(), $layerId));
        } catch (\Exception $e) {
            return response()->json(['features' => []], 200);
        }
    }

    /**
     * API: Mengambil bounding box (extent) layer dari PostGIS
     * Digunakan untuk fitur "Zoom to Layer" di frontend.
     */
    public function getLayerBounds(Request $request)
    {
        $layerId   = $request->query('layer', '');
        $tableName = $this->layerService->getTableName($layerId);
        $layer     = $this->layerService->getLayerByName($tableName);

        if (!$layer) {
            return response()->json(['error' => 'Layer not found'], 404);
        }

        try {
            $bounds = Cache::remember(
                'layer_bounds_' . $tableName,
                now()->addHours(6),
                function () use ($tableName) {
                    $result = DB::table($tableName)
                        ->selectRaw('ST_Extent(ST_Transform(geom, 4326)) as extent')
                        ->first();

                    if ($result && $result->extent) {
                        preg_match('/BOX\(([^ ]+) ([^,]+),([^ ]+) ([^)]+)\)/', $result->extent, $m);
                        if (count($m) === 5) {
                            return [
                                'minx' => (float)$m[1],
                                'miny' => (float)$m[2],
                                'maxx' => (float)$m[3],
                                'maxy' => (float)$m[4],
                            ];
                        }
                    }

                    return null;
                }
            );

            if ($bounds) {
                return response()->json(['bbox' => $bounds]);
            }

            return response()->json(['error' => 'Extent not available'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to compute extent'], 500);
        }
    }

    public function proxyWmsTile(Request $request)
    {
        $incoming = [];
        foreach ($request->all() as $key => $value) {
            if (is_array($value)) {
                continue;
            }
            $incoming[strtoupper((string) $key)] = is_string($value) ? trim($value) : $value;
        }

        $service   = strtoupper((string) ($incoming['SERVICE'] ?? 'WMS'));
        $wmsRequest = strtoupper((string) ($incoming['REQUEST'] ?? ''));

        if ($service !== 'WMS' || !in_array($wmsRequest, ['GETMAP', 'GETLEGENDGRAPHIC'], true)) {
            return response('', 400);
        }

        $workspace = (string) config('geoserver.workspace');
        $layersParam = (string) ($incoming['LAYERS'] ?? $incoming['LAYER'] ?? '');
        $layers = array_values(array_filter(array_map('trim', explode(',', $layersParam)), fn ($l) => $l !== ''));

        if (empty($layers)) {
            return response('', 400);
        }

        // Periksa LAYERS dan LAYER sekaligus agar tidak bisa diselundupkan
        $requested = $layers;
        if (!empty($incoming['LAYER'])) {
            $requested[] = $incoming['LAYER'];
        }
        foreach ($requested as $layerName) {
            abort_unless($this->canSeeLayer($layerName), 403);
        }

        foreach ($layers as $layerName) {
            if (!preg_match('/^[A-Za-z0-9_.-]+:[A-Za-z0-9_.-]+$/', $layerName)) {
                return response('', 400);
            }
            $layerWorkspace = strstr($layerName, ':', true);
            if (strcasecmp((string) $layerWorkspace, $workspace) !== 0) {
                return response('', 403);
            }
        }

        $allowedParams = [
            'SERVICE', 'VERSION', 'REQUEST', 'LAYERS', 'LAYER', 'STYLES', 'FORMAT',
            'TRANSPARENT', 'WIDTH', 'HEIGHT', 'SRS', 'CRS', 'BBOX', 'CQL_FILTER',
            'TILED', 'FORMAT_OPTIONS', 'EXCEPTIONS', 'BGCOLOR', 'LEGEND_OPTIONS',
            'DPI', 'MAP_RESOLUTION', 'SCALE',
        ];

        $params = [];
        foreach ($allowedParams as $key) {
            if (array_key_exists($key, $incoming)) {
                $params[$key] = $incoming[$key];
            }
        }

        $format = strtolower((string) ($params['FORMAT'] ?? 'image/png'));
        if (!in_array($format, ['image/png', 'image/jpeg', 'image/gif'], true)) {
            return response('', 400);
        }

        $baseUrl   = rtrim(config('geoserver.url'), '/');
        $gsUser    = config('geoserver.user');
        $gsPass    = config('geoserver.pass');
        $isGetMap  = $wmsRequest === 'GETMAP';
        $cqlFilter = trim((string) ($params['CQL_FILTER'] ?? ''));
        $standardUrl = $baseUrl . '/' . $workspace . '/wms';
        $gwcUrl      = $baseUrl . '/gwc/service/wms';

        $fetch = function (string $url) use ($params, $gsUser, $gsPass) {
            return Http::withBasicAuth($gsUser, $gsPass)
                ->timeout(30)
                ->get($url, $params);
        };

        try {
            $useGwc = $isGetMap && $cqlFilter === '';
            $response = $fetch($useGwc ? $gwcUrl : $standardUrl);

            $isUsable = $response->successful()
                && str_starts_with(strtolower((string) $response->header('Content-Type')), 'image/');

            if ($useGwc && !$isUsable) {
                $useGwc = false;
                $response = $fetch($standardUrl);
                $isUsable = $response->successful()
                    && str_starts_with(strtolower((string) $response->header('Content-Type')), 'image/');
            }

            if (!$isUsable) {
                return response('', 502);
            }

            $contentType = $response->header('Content-Type') ?: 'image/png';
            $maxAge = $isGetMap && $cqlFilter === '' ? 300 : ($isGetMap ? 30 : 300);

            return response($response->body(), 200, [
                'Content-Type'  => $contentType,
                'Cache-Control' => 'private, max-age=' . $maxAge,
            ]);
        } catch (\Throwable $e) {
            return response('', 502);
        }
    }
}