<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    public function exportToCsv($query, array $selectCols, string $fileName): StreamedResponse
    {
        return new StreamedResponse(function () use ($query, $selectCols) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $selectCols);

            $query->chunk(2000, function ($rows) use ($file) {
                foreach ($rows as $row) {
                    fputcsv($file, (array) $row);
                }
            });
            fclose($file);
        }, 200, [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=$fileName",
        ]);
    }

    public function exportToGeoJson($query, array $selectCols, array $dbColumns, string $fileName): StreamedResponse
    {
        $geomCol = collect($dbColumns)->first(fn($c) => in_array(strtolower($c), ['geom', 'geometry', 'shape']));

        // Exclude geom columns from properties
        $propCols = array_filter($selectCols, fn($c) => !in_array(strtolower($c), [$geomCol, 'min_lat', 'max_lat', 'min_lng', 'max_lng']));

        $query->select($propCols)
              ->addSelect(DB::raw("ST_AsGeoJSON(\"$geomCol\") as geojson_geom"));

        return new StreamedResponse(function () use ($query) {
            if (ob_get_level() > 0) ob_end_clean();
            $handle = fopen('php://output', 'w');
            fwrite($handle, '{"type":"FeatureCollection","features":[');
            
            $isFirst = true;
            $idCol   = Schema::hasColumn($query->from, 'gid') ? 'gid' : 'id';

            $query->orderBy($idCol)->chunk(500, function ($rows) use ($handle, &$isFirst) {
                foreach ($rows as $row) {
                    if (empty($row->geojson_geom)) continue;
                    if (!$isFirst) fwrite($handle, ',');
                    $properties = (array) $row;
                    $geometry   = $properties['geojson_geom'];
                    unset($properties['geojson_geom']);
                    $feature = [
                        'type'       => 'Feature',
                        'geometry'   => json_decode($geometry),
                        'properties' => $properties,
                    ];
                    fwrite($handle, json_encode($feature));
                    $isFirst = false;
                }
                flush();
            });

            fwrite($handle, ']}');
            fclose($handle);
        }, 200, [
            'Content-Type'        => 'application/geo+json',
            'Content-Disposition' => "attachment; filename=$fileName",
        ]);
    }
}
