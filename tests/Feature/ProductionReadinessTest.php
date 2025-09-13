<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Site;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create admin user
        $this->admin = User::factory()->create([
            'email' => 'admin@test.com',
            'role' => 'admin',
        ]);
        
        // Create test site
        $this->site = Site::factory()->create([
            'owner_user_id' => $this->admin->id,
            'domain' => 'test.com',
            'settings_json' => [
                'name' => 'Test Site',
                'widget_primary_color' => '#3B82F6',
            ]
        ]);
    }

    /** @test */
    public function admin_login_works_correctly()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        
        $response = $this->post('/login', [
            'email' => $this->admin->email,
            'password' => 'password',
        ]);
        
        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
    }

    /** @test */
    public function admin_dashboard_loads_without_errors()
    {
        $response = $this->actingAs($this->admin)->get('/admin');
        $response->assertStatus(200);
        $response->assertViewIs('admin.dashboard.index');
    }

    /** @test */
    public function analytics_page_works()
    {
        $response = $this->actingAs($this->admin)->get('/admin/analytics');
        $response->assertStatus(200);
        $response->assertViewIs('admin.analytics.index');
    }

    /** @test */
    public function settings_page_loads_and_updates()
    {
        $response = $this->actingAs($this->admin)->get('/admin/settings');
        $response->assertStatus(200);
        
        // Test settings update
        $response = $this->actingAs($this->admin)->post('/admin/settings/update', [
            'site_id' => $this->site->id,
            'settings' => [
                'widget_primary_color' => '#FF5722',
                'site_name' => 'Updated Site Name',
            ]
        ]);
        
        $response->assertRedirect();
        $response->assertSessionHas('success');
        
        // Verify settings were saved
        $setting = Setting::where('site_id', $this->site->id)
            ->where('key', 'widget_primary_color')
            ->first();
        $this->assertEquals('#FF5722', $setting->value_json);
    }

    /** @test */
    public function site_management_works()
    {
        $response = $this->actingAs($this->admin)->get('/admin/sites');
        $response->assertStatus(200);
        
        // Test site creation
        $response = $this->actingAs($this->admin)->post('/admin/sites', [
            'domain' => 'newsite.com',
            'name' => 'New Site',
            'description' => 'Test site description',
        ]);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('sites', [
            'domain' => 'newsite.com',
            'owner_user_id' => $this->admin->id,
        ]);
    }

    /** @test */
    public function unauthorized_access_is_blocked()
    {
        $otherUser = User::factory()->create();
        
        // Test that other user cannot access admin panel
        $response = $this->actingAs($otherUser)->get('/admin');
        $response->assertStatus(200); // Should still load but with no sites
        
        // Test that other user cannot access site they don't own
        $response = $this->actingAs($otherUser)->get("/admin/sites/{$this->site->id}");
        $response->assertStatus(403);
    }

    /** @test */
    public function widget_loads_correctly()
    {
        $response = $this->get('/widget/loader.js');
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/javascript');
        
        $response = $this->get('/demo.html');
        $response->assertStatus(200);
    }

    /** @test */
    public function api_endpoints_are_protected()
    {
        // Test chat API requires proper site validation
        $response = $this->post('/api/chat', [
            'message' => 'Test message',
            'site_id' => $this->site->id,
        ]);
        
        $response->assertStatus(200); // Should work with valid site
        
        // Test with invalid site
        $response = $this->post('/api/chat', [
            'message' => 'Test message',
            'site_id' => 99999,
        ]);
        
        $response->assertStatus(404);
    }

    /** @test */
    public function environment_is_configured_correctly()
    {
        $this->assertNotEmpty(config('app.key'));
        $this->assertEquals('production', config('app.env'));
        $this->assertFalse(config('app.debug'));
        $this->assertEquals('database', config('session.driver'));
    }

    /** @test */
    public function database_migrations_are_complete()
    {
        $this->assertDatabaseHasTable('users');
        $this->assertDatabaseHasTable('sites');
        $this->assertDatabaseHasTable('settings');
        $this->assertDatabaseHasTable('conversations');
        $this->assertDatabaseHasTable('messages');
        $this->assertDatabaseHasTable('kb_documents');
        $this->assertDatabaseHasTable('analytics_daily');
    }

    /** @test */
    public function csrf_protection_is_enabled()
    {
        $response = $this->post('/admin/settings/update', [
            'site_id' => $this->site->id,
            'settings' => ['test' => 'value'],
        ]);
        
        $response->assertStatus(419); // CSRF token mismatch
    }

    protected function assertDatabaseHasTable(string $table): void
    {
        $this->assertTrue(
            \Schema::hasTable($table),
            "Database table '{$table}' does not exist"
        );
    }
}
