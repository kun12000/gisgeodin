<?php

namespace App\Services;

use App\Models\Layer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MapLayerService
{
    protected $cqlService;

    public function __construct(CqlFilterService $cqlService)
    {
        $this->cqlService = $cqlService;
    }

    public function getTableName(string $layerId): string
    {
        $workspace = config('geoserver.workspace');
        return str_replace($workspace . ':', '', $layerId);
    }

    public function getLayerByName(string $tableName)
    {
        return Layer::where('name', $tableName)->first();
    }

    public function getAllowedColumns(string $tableName, $user): ?array
    {
        $layer = $this->getLayerByName($tableName);
        if (!$layer) return null;

        if (!$user) {
            return ['gid', 'id', 'lat', 'lng'];
        }

        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return ['*'];
        }

        $pivot = DB::table('layer_user')
            ->where('user_id', $user->id)
            ->where('layer_id', $layer->id)
            ->first();

        if (!$pivot || !$pivot->allowed_columns) {
            return ['gid', 'id', 'lat', 'lng'];
        }

        $allowed = json_decode($pivot->allowed_columns, true);
        $technicalFields = ['gid', 'id', 'lat', 'lng', 'min_lat', 'min_lng', 'max_lat', 'max_lng', 'geom', 'geometry'];

        return array_unique(array_merge($allowed, $technicalFields));
    }

    public function buildQuery(string $layerId, ?string $cqlFilter, ?string $search, $user, array &$outMeta = [])
    {
        $tableName = $this->getTableName($layerId);
        $allowedCols = $this->getAllowedColumns($tableName, $user);

        if (!$allowedCols) {
            return null; // Unauthorized
        }

        $dbColumns = Schema::getColumnListing($tableName);

        if (in_array('*', $allowedCols)) {
            $selectCols = array_filter($dbColumns, fn($col) =>
                !in_array(strtolower($col), ['geom', 'geometry', 'shape'])
            );
        } else {
            $selectCols = array_intersect($dbColumns, $allowedCols);
        }

        $query = DB::table($tableName)->select($selectCols);

        if (!empty($cqlFilter)) {
            $this->cqlService->applyToQuery($query, $cqlFilter, $dbColumns);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($selectCols, $search) {
                foreach ($selectCols as $col) {
                    $q->orWhereRaw("CAST(\"$col\" AS TEXT) ILIKE ?", ['%' . $search . '%']);
                }
            });
        }

        $idCol = in_array('gid', $dbColumns) ? 'gid' : (in_array('id', $dbColumns) ? 'id' : null);

        $outMeta = [
            'tableName' => $tableName,
            'dbColumns' => $dbColumns,
            'allowedCols' => $allowedCols,
            'selectCols' => $selectCols,
            'idCol' => $idCol
        ];

        return $query;
    }
}
