<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Site;
use App\Models\KbDocument;
use App\Models\FaqPair;
use App\Models\Flow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $site;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create(['role' => 'admin']);
        $this->site = Site::factory()->create(['owner_user_id' => $this->user->id]);
        
        Sanctum::actingAs($this->user);
    }

    public function test_admin_can_create_site()
    {
        $response = $this->postJson('/api/admin/sites', [
            'domain' => 'newsite.example.com',
            'title' => 'New Test Site',
            'description' => 'A test site for testing'
        ]);

        $response->assertStatus(201)
                ->assertJsonStructure(['id', 'domain', 'title']);
    }

    public function test_admin_can_list_sites()
    {
        $response = $this->getJson('/api/admin/sites');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        '*' => ['id', 'domain', 'title', 'created_at']
                    ]
                ]);
    }

    public function test_admin_can_upload_knowledge_base_document()
    {
        $response = $this->postJson("/api/admin/sites/{$this->site->id}/kb/documents", [
            'title' => 'Test Document',
            'content' => 'This is test content for the knowledge base.',
            'language' => 'en'
        ]);

        $response->assertStatus(201)
                ->assertJsonStructure(['id', 'title', 'status']);
    }

    public function test_admin_can_create_faq_pair()
    {
        $response = $this->postJson("/api/admin/sites/{$this->site->id}/kb/faq", [
            'question' => 'What is this service?',
            'answer_md' => 'This is a chatbot service that helps answer customer questions.',
            'language' => 'en',
            'tags' => ['general', 'service']
        ]);

        $response->assertStatus(201)
                ->assertJsonStructure(['id', 'question', 'answer_md']);
    }

    public function test_admin_can_view_analytics()
    {
        $response = $this->getJson("/api/admin/sites/{$this->site->id}/analytics");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'conversations_count',
                    'messages_count',
                    'avg_satisfaction',
                    'top_questions'
                ]);
    }

    public function test_admin_can_create_flow()
    {
        $flowData = [
            'title' => 'Test Flow',
            'description' => 'A test automation flow',
            'trigger_type' => 'keyword',
            'trigger_config' => ['keywords' => ['help', 'support']],
            'graph_json' => [
                'nodes' => [
                    ['id' => 'node1', 'type' => 'trigger', 'position' => ['x' => 100, 'y' => 100]]
                ],
                'edges' => []
            ]
        ];

        $response = $this->postJson("/api/admin/sites/{$this->site->id}/flows", $flowData);

        $response->assertStatus(201)
                ->assertJsonStructure(['id', 'title', 'trigger_type']);
    }

    public function test_admin_can_handle_dsar_request()
    {
        $response = $this->postJson('/api/admin/dsar', [
            'email' => 'user@example.com',
            'request_type' => 'export'
        ]);

        $response->assertStatus(201)
                ->assertJsonStructure(['id', 'email', 'request_type', 'status']);
    }

    public function test_unauthorized_user_cannot_access_admin_endpoints()
    {
        $regularUser = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($regularUser);

        $response = $this->getJson('/api/admin/sites');

        $response->assertStatus(403);
    }

    public function test_admin_can_delete_site()
    {
        $site = Site::factory()->create(['owner_user_id' => $this->user->id]);

        $response = $this->deleteJson("/api/admin/sites/{$site->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('sites', ['id' => $site->id]);
    }

    public function test_admin_can_update_site_settings()
    {
        $response = $this->putJson("/api/admin/sites/{$this->site->id}", [
            'title' => 'Updated Site Title',
            'description' => 'Updated description'
        ]);

        $response->assertStatus(200)
                ->assertJson([
                    'title' => 'Updated Site Title',
                    'description' => 'Updated description'
                ]);
    }
}
