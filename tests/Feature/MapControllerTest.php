<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Layer;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MapControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test user manually since HasFactory is not used in User model
        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_login_page_loads_successfully(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('Sign in to Geodin-GIS');
    }

    public function test_unauthenticated_requests_are_blocked(): void
    {
        // Unauthenticated access to map api should return 401
        $response = $this->getJson('/api/active-layers');
        $response->assertStatus(401);
        $response->assertJsonFragment(['message' => 'Silakan login untuk mengakses fitur ini.']);
    }

    public function test_active_layers_returns_published_layers_for_authenticated_users(): void
    {
        // Create layers
        Layer::create([
            'name' => 'jalan_utama',
            'title' => 'Jalan Utama',
            'workspace' => 'webgis',
            'datastore' => 'pg_store',
            'is_published' => true,
            'is_public' => true,
        ]);

        Layer::create([
            'name' => 'jalan_rahasia',
            'title' => 'Jalan Rahasia',
            'workspace' => 'webgis',
            'datastore' => 'pg_store',
            'is_published' => false,
            'is_public' => true,
        ]);

        $response = $this->actingAs($this->user)->get('/api/active-layers');

        $response->assertStatus(200);
        $response->assertJsonFragment(['name' => 'jalan_utama']);
        $response->assertJsonMissing(['name' => 'jalan_rahasia']);
    }

    public function test_normalize_cql_endpoint(): void
    {
        // Create Layer
        Layer::create([
            'name' => 'jalan_utama',
            'title' => 'Jalan Utama',
            'workspace' => 'webgis',
            'datastore' => 'pg_store',
            'is_published' => true,
            'is_public' => true,
        ]);

        $response = $this->actingAs($this->user)->get(route('map.api.normalize-cql', [
            'layer' => 'webgis:jalan_utama',
            'cql_filter' => "nama_jalan = 'Sudirman'"
        ]));

        $response->assertStatus(200);
        $response->assertJsonStructure(['cql_filter']);
    }

    public function test_proxy_identify_endpoint(): void
    {
        $this->makeLayer(true);
        Http::fake([
            '*/wms*' => Http::response(['features' => [['id' => 1]]], 200)
        ]);

        $response = $this->actingAs($this->user)->get(route('map.api.identify', [
            'layer' => 'webgis:jalan_utama',
            'bbox' => '100,-10,120,0',
            'width' => 256,
            'height' => 256,
            'x' => 10,
            'y' => 10,
        ]));

        $response->assertStatus(200);
        $response->assertJsonFragment(['features' => [['id' => 1]]]);
    }

    public function test_proxy_get_feature_endpoint(): void
    {
        $this->makeLayer(true);
        Http::fake([
            '*/ows*' => Http::response(['features' => [['id' => 1]]], 200)
        ]);

        $response = $this->actingAs($this->user)->get(route('map.api.get-feature', [
            'layer' => 'webgis:jalan_utama',
            'featureId' => 'jalan_utama.1',
        ]));

        $response->assertStatus(200);
        $response->assertJsonFragment(['features' => [['id' => 1]]]);
    }

    public function test_wms_tile_proxy_uses_geowebcache_and_cache_header(): void
    {
        $this->makeLayer(true);
        Http::fake([
            '*/gwc/service/wms*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
        ]);

        $response = $this->get('/api/map/wms-tile?SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&LAYERS=webgis:jalan_utama&FORMAT=image/png&SRS=EPSG:3857&BBOX=1,2,3,4&WIDTH=256&HEIGHT=256&TRANSPARENT=true&_t=123');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/gwc/service/wms')
                && !str_contains($request->url(), '_t=');
        });
    }

    public function test_wms_tile_proxy_uses_standard_wms_for_cql_filter(): void
    {
        $this->makeLayer(true);
        Http::fake([
            '*/webgis/wms*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
        ]);

        $response = $this->get('/api/map/wms-tile?SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&LAYERS=webgis:jalan_utama&FORMAT=image/png&SRS=EPSG:3857&BBOX=1,2,3,4&WIDTH=256&HEIGHT=256&CQL_FILTER=' . urlencode("nama = 'A'"));

        $response->assertStatus(200);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/webgis/wms') && !str_contains($request->url(), '/gwc/'));
    }

    public function test_wms_tile_proxy_rejects_foreign_workspace_layer(): void
    {
        $response = $this->get('/api/map/wms-tile?SERVICE=WMS&REQUEST=GetMap&LAYERS=topp:states&FORMAT=image/png');

        $response->assertStatus(403);
    }

    public function test_guest_cannot_get_tiles_of_private_layer(): void
    {
        $this->makeLayer(false);
        Http::fake();

        $this->get('/api/map/wms-tile?SERVICE=WMS&REQUEST=GetMap&LAYERS=webgis:jalan_utama&FORMAT=image/png')
            ->assertStatus(403);
        Http::assertNothingSent();
    }

    private function makeLayer(bool $public): Layer
    {
        return Layer::create([
            'name' => 'jalan_utama', 'title' => 'Jalan Utama', 'workspace' => 'webgis',
            'datastore' => 'pg_store', 'is_published' => true, 'is_public' => $public,
        ]);
    }
}
