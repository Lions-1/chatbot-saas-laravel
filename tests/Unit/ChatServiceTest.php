<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Site;
use App\Models\FaqPair;
use App\Models\KbDocument;
use App\Models\KbChunk;
use App\Services\Chat\ChatService;
use App\Services\Search\SearchService;
use App\Services\Security\SecurityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class ChatServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $chatService;
    protected $searchService;
    protected $securityService;
    protected $site;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->searchService = Mockery::mock(SearchService::class);
        $this->securityService = Mockery::mock(SecurityService::class);
        
        $this->chatService = new ChatService($this->searchService, $this->securityService);
        
        $this->site = Site::factory()->create();
        $this->createTestData();
    }

    public function test_process_message_returns_faq_answer()
    {
        $this->searchService->shouldReceive('searchFaq')
            ->once()
            ->andReturn([
                'answer' => 'Getting started is easy! Follow our setup guide.',
                'confidence' => 0.95,
                'source' => 'faq'
            ]);

        $this->securityService->shouldReceive('filterContent')
            ->once()
            ->andReturnUsing(function($content) { return $content; });

        $result = $this->chatService->processMessage(
            $this->site,
            'test_session',
            'How do I get started?',
            'en'
        );

        $this->assertArrayHasKey('content', $result);
        $this->assertArrayHasKey('confidence', $result);
        $this->assertArrayHasKey('provider', $result);
        $this->assertEquals('kb-only', $result['provider']);
    }

    public function test_process_message_handles_empty_query()
    {
        $result = $this->chatService->processMessage(
            $this->site,
            'test_session',
            '',
            'en'
        );

        $this->assertStringContains('ask a question', strtolower($result['content']));
    }

    public function test_process_message_filters_harmful_content()
    {
        $this->securityService->shouldReceive('filterContent')
            ->once()
            ->andReturn('[FILTERED]');

        $this->searchService->shouldReceive('searchFaq')
            ->once()
            ->andReturn([
                'answer' => 'Some harmful content here',
                'confidence' => 0.8,
                'source' => 'faq'
            ]);

        $result = $this->chatService->processMessage(
            $this->site,
            'test_session',
            'Tell me something bad',
            'en'
        );

        $this->assertEquals('[FILTERED]', $result['content']);
    }

    public function test_process_message_with_streaming_callback()
    {
        $chunks = [];
        $callback = function($chunk) use (&$chunks) {
            $chunks[] = $chunk;
        };

        $this->searchService->shouldReceive('searchFaq')
            ->once()
            ->andReturn([
                'answer' => 'This is a test answer that will be streamed.',
                'confidence' => 0.9,
                'source' => 'faq'
            ]);

        $this->securityService->shouldReceive('filterContent')
            ->once()
            ->andReturnUsing(function($content) { return $content; });

        $result = $this->chatService->processMessageStream(
            $this->site,
            'test_session',
            'Test question',
            'en',
            $callback
        );

        $this->assertNotEmpty($chunks);
        $this->assertArrayHasKey('content', $result);
    }

    public function test_process_message_creates_conversation_record()
    {
        $this->searchService->shouldReceive('searchFaq')
            ->once()
            ->andReturn([
                'answer' => 'Test answer',
                'confidence' => 0.8,
                'source' => 'faq'
            ]);

        $this->securityService->shouldReceive('filterContent')
            ->once()
            ->andReturnUsing(function($content) { return $content; });

        $this->chatService->processMessage(
            $this->site,
            'test_session_123',
            'Test question',
            'en'
        );

        $this->assertDatabaseHas('conversations', [
            'site_id' => $this->site->id,
            'session_id' => 'test_session_123'
        ]);

        $this->assertDatabaseHas('messages', [
            'content' => 'Test question',
            'is_user' => true
        ]);

        $this->assertDatabaseHas('messages', [
            'content' => 'Test answer',
            'is_user' => false
        ]);
    }

    public function test_process_message_handles_low_confidence_results()
    {
        $this->searchService->shouldReceive('searchFaq')
            ->once()
            ->andReturn([
                'answer' => 'Uncertain answer',
                'confidence' => 0.3,
                'source' => 'faq'
            ]);

        $this->securityService->shouldReceive('filterContent')
            ->once()
            ->andReturnUsing(function($content) { return $content; });

        $result = $this->chatService->processMessage(
            $this->site,
            'test_session',
            'Obscure question',
            'en'
        );

        $this->assertLessThan(0.5, $result['confidence']);
        $this->assertStringContains('not sure', strtolower($result['content']));
    }

    protected function createTestData()
    {
        FaqPair::create([
            'site_id' => $this->site->id,
            'question' => 'How do I get started?',
            'answer_md' => 'Getting started is easy! Follow our setup guide.',
            'language' => 'en'
        ]);

        $document = KbDocument::create([
            'site_id' => $this->site->id,
            'source_type' => 'upload',
            'url_or_path' => '/test/doc.md',
            'status' => 'completed',
            'lang' => 'en',
            'hash' => hash('sha256', 'test content')
        ]);

        KbChunk::create([
            'doc_id' => $document->id,
            'ordinal' => 0,
            'text_md' => 'This is test content for knowledge base search.',
            'tokens' => 10,
            'lang' => 'en'
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
