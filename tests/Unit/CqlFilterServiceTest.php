<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\CqlFilterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CqlFilterServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CqlFilterService $cqlService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cqlService = new CqlFilterService();
    }

    public function test_get_actual_column_name_case_insensitive(): void
    {
        $allowedColumns = ['id', 'Name', 'GEOM', 'created_at'];

        $this->assertEquals('Name', $this->cqlService->getActualColumnName('name', $allowedColumns));
        $this->assertEquals('GEOM', $this->cqlService->getActualColumnName('geom', $allowedColumns));
        $this->assertEquals('created_at', $this->cqlService->getActualColumnName('CREATED_AT', $allowedColumns));
        $this->assertNull($this->cqlService->getActualColumnName('non_existent', $allowedColumns));
    }

    public function test_normalize_cql_filter(): void
    {
        $columns = ['gid', 'nama_jalan', 'status', 'foto'];

        // Test normal operator
        $cql = "nama_jalan = 'Sudirman'";
        $normalized = $this->cqlService->normalize($cql, $columns);
        $this->assertEquals("nama_jalan = 'Sudirman'", $normalized);

        // Test case-insensitive column matching
        $cql = "NAMA_JALAN = 'Sudirman'";
        $normalized = $this->cqlService->normalize($cql, $columns);
        $this->assertEquals("nama_jalan = 'Sudirman'", $normalized);

        // Test IS NULL and IS NOT NULL mapping for image/foto columns
        $cql = "foto IS NOT NULL";
        $normalized = $this->cqlService->normalize($cql, $columns);
        $this->assertEquals("foto LIKE 'http%'", $normalized);

        $cql = "foto IS NULL";
        $normalized = $this->cqlService->normalize($cql, $columns);
        $this->assertEquals("(foto IS NULL OR foto NOT LIKE 'http%')", $normalized);

        // Test IS NOT NULL for standard columns
        $cql = "status IS NOT NULL";
        $normalized = $this->cqlService->normalize($cql, $columns);
        $this->assertEquals("status IS NOT NULL AND status <> ''", $normalized);

        // Test multiple conditions separated by AND
        $cql = "status = 'Active' AND NAMA_JALAN LIKE '%Sudirman%'";
        $normalized = $this->cqlService->normalize($cql, $columns);
        $this->assertEquals("status = 'Active' AND nama_jalan LIKE '%Sudirman%'", $normalized);
    }

    public function test_apply_to_query(): void
    {
        $columns = ['gid', 'nama_jalan', 'status'];
        
        // We use query builder on a dummy table
        $query = DB::table('dummy_table');

        // Test standard equal operator
        $this->cqlService->applyToQuery($query, "nama_jalan = 'Sudirman'", $columns);
        $sql = $query->toSql();
        $this->assertStringContainsString('nama_jalan', $sql);
        $this->assertStringContainsString('=', $sql);
        $this->assertEquals(['Sudirman'], $query->getBindings());

        // Reset query
        $query = DB::table('dummy_table');
        
        // Test LIKE / ILIKE operator
        $this->cqlService->applyToQuery($query, "nama_jalan ILIKE '%Sudirman%'", $columns);
        $sql = $query->toSql();
        $this->assertStringContainsString('ILIKE', $sql);
    }
}
