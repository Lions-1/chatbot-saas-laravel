<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WidgetTest extends TestCase
{
    use RefreshDatabase;

    protected $site;

    protected function setUp(): void
    {
        parent::setUp();
        
        $user = User::factory()->create();
        $this->site = Site::factory()->create([
            'owner_user_id' => $user->id,
            'domain' => 'test.example.com'
        ]);
    }

    public function test_widget_script_loads_successfully()
    {
        $response = $this->get("/widget/{$this->site->id}/script.js");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/javascript');
        $this->assertStringContains('NoteTakerWidget', $response->getContent());
    }

    public function test_widget_iframe_loads_successfully()
    {
        $response = $this->get("/widget/{$this->site->id}/iframe");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->assertStringContains('<!DOCTYPE html>', $response->getContent());
    }

    public function test_widget_assets_are_served()
    {
        // Test CSS asset
        $response = $this->get('/widget/assets/widget.css');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/css; charset=UTF-8');

        // Test JS asset
        $response = $this->get('/widget/assets/widget.js');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/javascript');
    }

    public function test_widget_respects_site_configuration()
    {
        $this->site->update([
            'widget_config' => [
                'theme' => 'dark',
                'position' => 'bottom-left',
                'primary_color' => '#007bff'
            ]
        ]);

        $response = $this->get("/widget/{$this->site->id}/iframe");
        
        $content = $response->getContent();
        $this->assertStringContains('dark', $content);
        $this->assertStringContains('#007bff', $content);
    }

    public function test_widget_handles_invalid_site_id()
    {
        $response = $this->get('/widget/invalid-site-id/script.js');
        $response->assertStatus(404);
    }

    public function test_widget_includes_accessibility_features()
    {
        $response = $this->get("/widget/{$this->site->id}/iframe");
        
        $content = $response->getContent();
        $this->assertStringContains('aria-', $content);
        $this->assertStringContains('role=', $content);
        $this->assertStringContains('tabindex=', $content);
    }

    public function test_widget_supports_rtl_languages()
    {
        $this->site->update([
            'widget_config' => [
                'language' => 'ar',
                'rtl' => true
            ]
        ]);

        $response = $this->get("/widget/{$this->site->id}/iframe");
        
        $content = $response->getContent();
        $this->assertStringContains('dir="rtl"', $content);
    }

    public function test_widget_csp_headers_are_set()
    {
        $response = $this->get("/widget/{$this->site->id}/iframe");
        
        $this->assertNotNull($response->headers->get('Content-Security-Policy'));
        $this->assertNotNull($response->headers->get('X-Frame-Options'));
    }
}
