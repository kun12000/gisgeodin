<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Layer;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $admin;
    protected User $viewer;
    protected Layer $layer;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles and permissions
        $this->seed(RoleAndPermissionSeeder::class);

        // Fetch seeded users
        $this->superAdmin = User::where('email', 'superadmin@example.com')->first();
        $this->admin = User::where('email', 'admin@example.com')->first();
        $this->viewer = User::where('email', 'viewer@example.com')->first();

        // Register mock SQLite functions for PostGIS compatibility
        $pdo = DB::connection()->getPdo();
        $pdo->sqliteCreateFunction('st_centroid', fn($val) => $val);
        $pdo->sqliteCreateFunction('st_x', fn($val) => 110.0);
        $pdo->sqliteCreateFunction('st_y', fn($val) => -7.0);

        // Create a dummy layer
        $this->layer = Layer::create([
            'name' => 'dummy_jalan',
            'title' => 'Dummy Jalan',
            'workspace' => 'webgis',
            'datastore' => 'pg_store',
            'is_published' => true,
            'is_public' => true,
        ]);

        // Create the physical table in SQLite for testing
        Schema::create('dummy_jalan', function (Blueprint $table) {
            $table->id('gid');
            $table->string('nama_jalan');
            $table->float('lebar');
            $table->string('status');
            $table->text('geom')->nullable(); // Add spatial geom column
            $table->timestamps();
        });

        // Insert some dummy data
        DB::table('dummy_jalan')->insert([
            'nama_jalan' => 'Jl. Sudirman',
            'lebar' => 12.5,
            'status' => 'Baik',
            'geom' => 'POINT(110.0 -7.0)',
        ]);
    }

    public function test_wfst_update_endpoint_blocks_viewer_role(): void
    {
        $response = $this->actingAs($this->viewer)->postJson(route('map.proxy.update'), [
            'layerId' => 'webgis:dummy_jalan',
            'featureId' => 'dummy_jalan.1',
            'column' => 'nama_jalan',
            'value' => 'Jl. Thamrin',
        ]);

        $response->assertStatus(403);
    }

    public function test_wfst_update_endpoint_allows_admin_role_with_validation(): void
    {
        // Mock GeoServer response
        Http::fake([
            '*/ows*' => Http::response('<TransactionResponse><TransactionSummary><totalUpdated>1</totalUpdated></TransactionSummary></TransactionResponse>', 200)
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('map.proxy.update'), [
            'layerId' => 'webgis:dummy_jalan',
            'featureId' => 'dummy_jalan.1',
            'column' => 'nama_jalan',
            'value' => 'Jl. Thamrin',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
    }

    public function test_column_level_authorization_restricts_viewer_to_default_columns(): void
    {
        // Viewer has no custom allowed columns in pivot, so they should only get default fields ('gid', 'id', 'lat', 'lng')
        $response = $this->actingAs($this->viewer)->getJson(route('map.api.table', [
            'layer' => 'webgis:dummy_jalan'
        ]));

        $response->assertStatus(200);
        $items = $response->json('items');
        
        $this->assertNotEmpty($items);
        $firstItem = $items[0];

        // Should contain 'gid' (default/technical column)
        $this->assertArrayHasKey('gid', $firstItem);
        
        // Should NOT contain 'nama_jalan', 'lebar', or 'status' (non-default fields)
        $this->assertArrayNotHasKey('nama_jalan', $firstItem);
        $this->assertArrayNotHasKey('lebar', $firstItem);
        $this->assertArrayNotHasKey('status', $firstItem);
    }

    public function test_column_level_authorization_allows_admin_all_columns(): void
    {
        // Admins can view all columns ('*')
        $response = $this->actingAs($this->admin)->getJson(route('map.api.table', [
            'layer' => 'webgis:dummy_jalan'
        ]));

        $response->assertStatus(200);
        $items = $response->json('items');
        
        $this->assertNotEmpty($items);
        $firstItem = $items[0];

        // Should contain 'gid', 'nama_jalan', 'lebar', 'status'
        $this->assertArrayHasKey('gid', $firstItem);
        $this->assertArrayHasKey('nama_jalan', $firstItem);
        $this->assertArrayHasKey('lebar', $firstItem);
        $this->assertArrayHasKey('status', $firstItem);
    }

    public function test_column_level_authorization_applies_pivot_allowed_columns_for_viewer(): void
    {
        // Grant viewer custom access only to 'nama_jalan' and 'status'
        $this->layer->users()->attach($this->viewer->id, [
            'allowed_columns' => json_encode(['nama_jalan', 'status'])
        ]);

        $response = $this->actingAs($this->viewer)->getJson(route('map.api.table', [
            'layer' => 'webgis:dummy_jalan'
        ]));

        $response->assertStatus(200);
        $items = $response->json('items');
        
        $this->assertNotEmpty($items);
        $firstItem = $items[0];

        // Should contain allowed columns: 'gid' (technical), 'nama_jalan', 'status'
        $this->assertArrayHasKey('gid', $firstItem);
        $this->assertArrayHasKey('nama_jalan', $firstItem);
        $this->assertArrayHasKey('status', $firstItem);

        // Should NOT contain 'lebar' (unauthorized column)
        $this->assertArrayNotHasKey('lebar', $firstItem);
    }

    public function test_wfst_update_column_injection_protection(): void
    {
        // Try updating a non-existent column (SQL Injection attempt or invalid data)
        $response = $this->actingAs($this->admin)->postJson(route('map.proxy.update'), [
            'layerId' => 'webgis:dummy_jalan',
            'featureId' => 'dummy_jalan.1',
            'column' => 'non_existent_col; DROP TABLE users;--',
            'value' => 'Malicious',
        ]);

        $response->assertStatus(422); // Validation failed
        $response->assertJsonValidationErrors(['column']);
    }
}
