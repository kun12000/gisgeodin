<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Database\Query\Builder;

class CqlFilterService
{
    /**
     * Helper: Mendapatkan nama kolom fisik yang benar (case-insensitive)
     */
    public function getActualColumnName(string $col, array $allowedDbColumns): ?string
    {
        $lowerCol = strtolower($col);
        foreach ($allowedDbColumns as $dbCol) {
            if (strtolower($dbCol) === $lowerCol) {
                return $dbCol;
            }
        }
        return null;
    }

    /**
     * Menerapkan CQL ke Query Builder.
     */
    public function applyToQuery(Builder $query, string $cql, array $allowedDbColumns): void
    {
        if (trim($cql) === '') return;

        // Pecah per AND (case-insensitive) hanya jika AND berada di luar tanda kutip tunggal
        $parts = preg_split('/\s+AND\s+(?=(?:[^\']*\'[^\']*\')*[^\']*$)/i', $cql);

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') continue;

            if (preg_match('/^(\w+)\s+IS\s+NOT\s+NULL$/i', $part, $m)) {
                $col = $m[1];
                $actualCol = $this->getActualColumnName($col, $allowedDbColumns);
                if (!$actualCol) continue;
                $query->whereNotNull($actualCol)->where($actualCol, '<>', '');
                continue;
            }

            if (preg_match('/^(\w+)\s+IS\s+NULL$/i', $part, $m)) {
                $col = $m[1];
                $actualCol = $this->getActualColumnName($col, $allowedDbColumns);
                if (!$actualCol) continue;
                $query->where(function($q) use ($actualCol) {
                    $q->whereNull($actualCol)->orWhere($actualCol, '=', '');
                });
                continue;
            }

            // LIKE '%value%'
            if (preg_match("/^(\w+)\s+(ILIKE|LIKE)\s+('(.*)')$/i", $part, $m)) {
                $col = $m[1];
                $val = $m[4]; // Mengambil string di dalam kutip
                $actualCol = $this->getActualColumnName($col, $allowedDbColumns);
                if (!$actualCol) continue;
                $query->whereRaw("\"$actualCol\"::text ILIKE ?", [$val]);
                continue;
            }

            // Operator perbandingan: =, !=, <>, >=, <=, >, <
            if (preg_match("/^(\w+)\s*(!=|<>|>=|<=|>|<|=)\s*(.+)$/", $part, $m)) {
                $col      = trim($m[1]);
                $operator = trim($m[2]);
                $rawVal   = trim($m[3]);

                $actualCol = $this->getActualColumnName($col, $allowedDbColumns);
                if (!$actualCol) continue;

                // Normalkan != ke <>
                if ($operator === '!=') $operator = '<>';

                // Strip kutip tunggal jika ada (nilai string)
                if (preg_match("/^'(.*)'$/", $rawVal, $vm)) {
                    $val = $vm[1];
                } elseif (is_numeric($rawVal)) {
                    $val = $rawVal + 0; // cast ke int/float
                } else {
                    $val = $rawVal;
                }

                $query->where($actualCol, $operator, $val);
                continue;
            }

            // Jika tidak cocok dengan pola apapun, abaikan (jangan crash)
            Log::debug("CQL filter: ekspresi tidak dikenali, dilewati: [{$part}]");
        }
    }

    /**
     * Menormalisasi string CQL untuk GeoServer WMS
     */
    public function normalize(string $cqlFilter, array $dbColumns): string
    {
        if (trim($cqlFilter) === '') {
            return '';
        }

        // Pecah per AND (case-insensitive) hanya jika AND berada di luar tanda kutip tunggal
        $parts = preg_split('/\s+AND\s+(?=(?:[^\']*\'[^\']*\')*[^\']*$)/i', $cqlFilter);
        $normalizedParts = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') continue;

            if (preg_match('/^(\w+)\s+(IS\s+NOT\s+NULL|IS\s+NULL)$/i', $part, $m)) {
                $col = $m[1];
                $op = strtoupper($m[2]);
                $actualCol = $this->getActualColumnName($col, $dbColumns);
                if (!$actualCol) continue; // SKIP non-existent columns
                
                $colName = $actualCol;
                if ($op === 'IS NOT NULL') {
                    if (in_array(strtolower($colName), ['image', 'foto', 'gambar'])) {
                        $normalizedParts[] = "{$colName} LIKE 'http%'";
                    } else {
                        $normalizedParts[] = "{$colName} IS NOT NULL AND {$colName} <> ''";
                    }
                } else {
                    if (in_array(strtolower($colName), ['image', 'foto', 'gambar'])) {
                        $normalizedParts[] = "({$colName} IS NULL OR {$colName} NOT LIKE 'http%')";
                    } else {
                        $normalizedParts[] = "({$colName} IS NULL OR {$colName} = '')";
                    }
                }
                continue;
            }

            if (preg_match("/^(\w+)\s+(ILIKE|LIKE)\s+('(.*)')$/i", $part, $m)) {
                $col = $m[1];
                $op = $m[2]; // ILIKE atau LIKE
                $val = $m[3]; // beserta tanda kutipnya
                $actualCol = $this->getActualColumnName($col, $dbColumns);
                if (!$actualCol) continue; // SKIP non-existent columns
                
                $normalizedParts[] = $actualCol . " " . $op . " " . $val;
                continue;
            }

            if (preg_match("/^(\w+)\s*(!=|<>|>=|<=|>|<|=)\s*(.+)$/", $part, $m)) {
                $col      = trim($m[1]);
                $operator = trim($m[2]);
                $rawVal   = trim($m[3]);

                $actualCol = $this->getActualColumnName($col, $dbColumns);
                if (!$actualCol) continue; // SKIP non-existent columns
                
                $normalizedParts[] = $actualCol . " " . $operator . " " . $rawVal;
                continue;
            }

            // Jika tidak match pattern apa-apa, biarkan saja
            $normalizedParts[] = $part;
        }

        return implode(' AND ', $normalizedParts);
    }
}
