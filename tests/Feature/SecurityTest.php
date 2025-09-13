<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function admin_routes_require_authentication()
    {
        $routes = [
            '/admin',
            '/admin/sites',
            '/admin/analytics',
            '/admin/settings',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertRedirect('/login');
        }
    }

    /** @test */
    public function users_can_only_access_their_own_sites()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        $site1 = Site::factory()->create(['owner_user_id' => $user1->id]);
        $site2 = Site::factory()->create(['owner_user_id' => $user2->id]);

        // User 1 should access their own site
        $response = $this->actingAs($user1)->get("/admin/sites/{$site1->id}");
        $response->assertStatus(200);

        // User 1 should NOT access user 2's site
        $response = $this->actingAs($user1)->get("/admin/sites/{$site2->id}");
        $response->assertStatus(403);
    }

    /** @test */
    public function session_security_is_configured()
    {
        $this->assertEquals('database', config('session.driver'));
        $this->assertTrue(config('session.encrypt'));
        $this->assertEquals('strict', config('session.same_site'));
        $this->assertTrue(config('session.secure') || !config('app.debug'));
    }

    /** @test */
    public function password_hashing_works()
    {
        $user = User::factory()->create(['password' => 'test123']);
        
        $this->assertTrue(\Hash::check('test123', $user->password));
        $this->assertFalse(\Hash::check('wrong', $user->password));
    }

    /** @test */
    public function rate_limiting_is_applied()
    {
        // Test login rate limiting
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/login', [
                'email' => 'test@example.com',
                'password' => 'wrong',
            ]);
        }
        
        $response->assertStatus(429); // Too Many Requests
    }
}
