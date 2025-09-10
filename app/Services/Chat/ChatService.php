<?php

namespace App\Services\Chat;

use App\Models\Site;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Search\SearchService;
use App\Services\Embed\EmbedService;
use App\Services\Flows\FlowService;
use App\Services\Security\SecurityService;

class ChatService
{
    public function __construct(
        private SearchService $searchService,
        private EmbedService $embedService,
        private FlowService $flowService,
        private SecurityService $securityService
    ) {}

    /**
     * Process a chat message and generate response
     */
    public function processMessage(Site $site, string $sessionId, string $message, string $locale = 'en'): array
    {
        // 1. Security validation
        $validationErrors = $this->securityService->validateMessage($message);
        if (!empty($validationErrors)) {
            return [
                'content' => 'Sorry, your message contains invalid content. Please rephrase your question.',
                'citations' => [],
                'confidence' => 0.0,
                'provider' => 'security-filter',
                'error' => 'Message validation failed'
            ];
        }

        // 2. Rate limiting check
        $rateLimitKey = "chat:{$site->id}:{$sessionId}";
        if ($this->securityService->checkRateLimit($rateLimitKey, 'chat_message')) {
            return [
                'content' => 'You are sending messages too quickly. Please wait a moment before trying again.',
                'citations' => [],
                'confidence' => 0.0,
                'provider' => 'rate-limit',
                'error' => 'Rate limit exceeded'
            ];
        }

        $this->securityService->hitRateLimit($rateLimitKey, 'chat_message');

        // 3. Sanitize input
        $sanitizedMessage = $this->securityService->sanitizeInput($message);
        
        $conversation = $this->getOrCreateConversation($site, $sessionId, $locale);
        
        // Store user message
        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content_md' => $sanitizedMessage,
        ]);

        // Generate response using RAG pipeline
        $response = $this->generateResponse($site, $sanitizedMessage, $locale);
        
        // Store assistant message
        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content_md' => $response['content'],
            'citations_json' => $response['citations'],
            'confidence' => $response['confidence'],
            'provider_used' => $response['provider'],
        ]);

        return $response;
    }

    private function getOrCreateConversation(Site $site, string $sessionId, string $locale): Conversation
    {
        $sessionHash = hash('sha256', $sessionId);
        
        return Conversation::firstOrCreate([
            'site_id' => $site->id,
            'session_id_hash' => $sessionHash,
        ], [
            'locale' => $locale,
            'consent_flag' => false,
        ]);
    }

    private function generateResponse(Site $site, string $message, string $locale): array
    {
        // RAG pipeline implementation
        $response = ['content' => '', 'citations' => [], 'confidence' => 0.0, 'provider' => 'unknown'];
        
        // 1. Flow processing - Check if message matches a flow
        $flow = $this->flowService->getDefaultFlow($site);
        if ($flow) {
            $flowResponse = $this->flowService->processConversationFlow($site, $message, $flow);
            if ($flowResponse['flow_used'] ?? false) {
                return [
                    'content' => $flowResponse['message'],
                    'citations' => [],
                    'confidence' => $flowResponse['confidence'],
                    'provider' => 'flow',
                ];
            }
        }

        // 2. FAQ matching - Check for direct FAQ matches first
        $faqResults = $this->searchService->searchFaqPairsEnhanced($site, $message, $locale, 3);
        if (!empty($faqResults) && $faqResults[0]['score'] > 0.5) {
            $bestFaq = $faqResults[0]['faq'];
            return [
                'content' => $bestFaq->answer_md,
                'citations' => [
                    [
                        'type' => 'faq',
                        'question' => $bestFaq->question,
                        'source' => 'FAQ Database'
                    ]
                ],
                'confidence' => min(1.0, $faqResults[0]['score'] + 0.3),
                'provider' => 'faq',
            ];
        }

        // 3. Knowledge base search using TF-IDF
        $kbResults = $this->searchService->searchKnowledgeBase($site, $message, $locale, 5);
        if (!empty($kbResults)) {
            $confidence = $this->searchService->calculateConfidence($kbResults, $message);
            
            if ($confidence > 0.3) {
                $synthesizedResponse = $this->synthesizeResponse($message, $kbResults, $faqResults);
                return [
                    'content' => $synthesizedResponse['content'],
                    'citations' => $synthesizedResponse['citations'],
                    'confidence' => $confidence,
                    'provider' => 'knowledge-base',
                ];
            }
        }

        // 4. Semantic search using embeddings (if available)
        try {
            $embeddingResults = $this->embedService->searchByText($message, 'local', 3);
            if (!$embeddingResults->isEmpty()) {
                $embeddingConfidence = $this->embedService->calculateConfidence($embeddingResults);
                
                if ($embeddingConfidence > 0.4) {
                    $synthesizedResponse = $this->synthesizeEmbeddingResponse($message, $embeddingResults);
                    return [
                        'content' => $synthesizedResponse['content'],
                        'citations' => $synthesizedResponse['citations'],
                        'confidence' => $embeddingConfidence,
                        'provider' => 'embeddings',
                    ];
                }
            }
        } catch (\Exception $e) {
            // Embedding search failed, continue with fallback
        }

        // 5. Fallback response when no good matches found
        return $this->generateFallbackResponse($message, $faqResults, $kbResults);
    }

    /**
     * Synthesize response from knowledge base search results
     */
    private function synthesizeResponse(string $query, array $kbResults, array $faqResults = []): array
    {
        $content = "Based on the information I found:\n\n";
        $citations = [];
        
        // Use top 3 results for synthesis
        $topResults = array_slice($kbResults, 0, 3);
        
        foreach ($topResults as $index => $result) {
            $chunk = $result['chunk'];
            $score = $result['score'];
            
            // Extract relevant snippet (first 200 characters)
            $snippet = substr($chunk->text_md, 0, 200);
            if (strlen($chunk->text_md) > 200) {
                $snippet .= '...';
            }
            
            $content .= ($index + 1) . ". " . trim($snippet) . "\n\n";
            
            $citations[] = [
                'type' => 'knowledge_base',
                'source' => $result['document_title'],
                'score' => round($score, 3),
                'chunk_id' => $chunk->id,
            ];
        }
        
        // Add FAQ context if available
        if (!empty($faqResults)) {
            $topFaq = $faqResults[0];
            if ($topFaq['score'] > 0.2) {
                $content .= "\nRelated FAQ: " . $topFaq['faq']->question . "\n";
                $citations[] = [
                    'type' => 'faq_reference',
                    'question' => $topFaq['faq']->question,
                    'score' => round($topFaq['score'], 3),
                ];
            }
        }
        
        $content .= "\nI hope this information helps answer your question. Is there anything specific you'd like me to clarify?";
        
        return [
            'content' => $content,
            'citations' => $citations,
        ];
    }

    /**
     * Synthesize response from embedding search results
     */
    private function synthesizeEmbeddingResponse(string $query, $embeddingResults): array
    {
        $content = "Based on my semantic understanding:\n\n";
        $citations = [];
        
        foreach ($embeddingResults->take(2) as $index => $result) {
            $chunk = $result['chunk'];
            $similarity = $result['similarity'];
            
            $snippet = substr($chunk->text_md, 0, 150);
            if (strlen($chunk->text_md) > 150) {
                $snippet .= '...';
            }
            
            $content .= ($index + 1) . ". " . trim($snippet) . "\n\n";
            
            $citations[] = [
                'type' => 'semantic_search',
                'source' => $chunk->document->url_or_path ?? 'Knowledge Base',
                'similarity' => round($similarity, 3),
                'chunk_id' => $chunk->id,
            ];
        }
        
        return [
            'content' => $content,
            'citations' => $citations,
        ];
    }

    /**
     * Generate fallback response when no good matches are found
     */
    private function generateFallbackResponse(string $message, array $faqResults = [], array $kbResults = []): array
    {
        $content = "I understand your question, but I don't have enough specific information to provide a comprehensive answer.";
        
        // Try to provide some context if weak matches exist
        if (!empty($faqResults) && $faqResults[0]['score'] > 0.1) {
            $content .= "\n\nHowever, you might find this related FAQ helpful: \"" . $faqResults[0]['faq']->question . "\"";
        } elseif (!empty($kbResults) && $kbResults[0]['score'] > 0.05) {
            $content .= "\n\nI found some potentially related information, but it might not directly answer your question.";
        }
        
        $content .= "\n\nCould you please rephrase your question or provide more specific details? This will help me give you a better answer.";
        
        return [
            'content' => $content,
            'citations' => [],
            'confidence' => 0.2,
            'provider' => 'fallback',
        ];
    }

    /**
     * Get conversation history for context
     */
    public function getConversationHistory(Site $site, string $sessionId, int $limit = 10): array
    {
        $conversation = $this->getOrCreateConversation($site, $sessionId, 'en');
        
        return Message::where('conversation_id', $conversation->id)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values()
            ->toArray();
    }
}