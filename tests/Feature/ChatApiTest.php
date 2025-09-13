<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Site;
use App\Models\KbDocument;
use App\Models\KbChunk;
use App\Models\FaqPair;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    protected $site;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->site = Site::factory()->create([
            'owner_user_id' => $this->user->id,
            'domain' => 'test.example.com'
        ]);
        
        // Create test knowledge base content
        $this->createTestKnowledgeBase();
    }

    public function test_chat_endpoint_returns_response()
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'How do I get started?',
            'session_id' => 'test_session_123',
            'site_id' => $this->site->domain,
            'locale' => 'en'
        ]);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'answer_md',
                    'citations',
                    'confidence',
                    'provider_used'
                ]);
    }

    public function test_chat_endpoint_validates_input()
    {
        $response = $this->postJson('/api/chat', [
            'message' => '', // Empty message
            'session_id' => 'test_session_123',
            'site_id' => $this->site->domain
        ]);

        $response->assertStatus(400)
                ->assertJsonStructure(['error', 'details']);
    }

    public function test_chat_endpoint_handles_long_messages()
    {
        $longMessage = str_repeat('This is a very long message. ', 100);
        
        $response = $this->postJson('/api/chat', [
            'message' => $longMessage,
            'session_id' => 'test_session_123',
            'site_id' => $this->site->domain
        ]);

        $response->assertStatus(400);
    }

    public function test_chat_endpoint_finds_faq_answers()
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'How do I get started?',
            'session_id' => 'test_session_123',
            'site_id' => $this->site->domain
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertNotEmpty($data['answer_md']);
        $this->assertIsArray($data['citations']);
        $this->assertIsNumeric($data['confidence']);
    }

    public function test_feedback_endpoint_accepts_ratings()
    {
        $response = $this->postJson('/api/feedback', [
            'session_id' => 'test_session_123',
            'rating' => 'up',
            'comment' => 'Very helpful!'
        ]);

        $response->assertStatus(200)
                ->assertJson(['status' => 'success']);
    }

    public function test_consent_endpoint_updates_conversation()
    {
        // First create a conversation by sending a message
        $this->postJson('/api/chat', [
            'message' => 'Test message',
            'session_id' => 'test_session_123',
            'site_id' => $this->site->domain
        ]);

        $response = $this->postJson('/api/consent', [
            'session_id' => 'test_session_123',
            'site_id' => $this->site->domain,
            'consent' => true
        ]);

        $response->assertStatus(200)
                ->assertJson(['status' => 'success']);
    }

    public function test_chat_stream_endpoint_returns_sse()
    {
        $response = $this->get('/api/chat/stream?' . http_build_query([
            'message' => 'How do I get started?',
            'session_id' => 'test_session_123',
            'site_id' => $this->site->domain,
            'locale' => 'en'
        ]));

        $response->assertStatus(200);
        $this->assertEquals('text/event-stream', $response->headers->get('Content-Type'));
    }

    public function test_health_endpoint_returns_status()
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'timestamp',
                    'version'
                ]);
    }

    public function test_rate_limiting_blocks_excessive_requests()
    {
        // Send multiple requests rapidly
        for ($i = 0; $i < 15; $i++) {
            $response = $this->postJson('/api/chat', [
                'message' => "Test message $i",
                'session_id' => 'test_session_123',
                'site_id' => $this->site->domain
            ]);
        }

        // Should be rate limited
        $response->assertStatus(429);
    }

    public function test_invalid_site_id_returns_error()
    {
        $response = $this->postJson('/api/chat', [
            'message' => 'Test message',
            'session_id' => 'test_session_123',
            'site_id' => 'nonexistent.example.com'
        ]);

        $response->assertStatus(500); // Site not found
    }

    protected function createTestKnowledgeBase()
    {
        // Create FAQ pairs
        FaqPair::create([
            'site_id' => $this->site->id,
            'question' => 'How do I get started?',
            'answer_md' => 'Getting started is easy! Simply sign up for an account and follow the setup wizard.',
            'language' => 'en',
            'tags' => json_encode(['getting-started', 'setup'])
        ]);

        FaqPair::create([
            'site_id' => $this->site->id,
            'question' => 'What are your pricing plans?',
            'answer_md' => 'We offer three plans: Starter ($29/month), Professional ($99/month), and Enterprise (custom pricing).',
            'language' => 'en',
            'tags' => json_encode(['pricing', 'plans'])
        ]);

        // Create knowledge base document
        $document = KbDocument::create([
            'site_id' => $this->site->id,
            'source_type' => 'upload',
            'url_or_path' => '/test/document.md',
            'status' => 'completed',
            'lang' => 'en',
            'hash' => hash('sha256', 'test content')
        ]);

        // Create chunks
        KbChunk::create([
            'doc_id' => $document->id,
            'ordinal' => 0,
            'text_md' => 'This is a test document about getting started with our platform.',
            'tokens' => 15,
            'lang' => 'en'
        ]);
    }
}
