<?php

namespace App\Services\Chat;

use App\Models\Site;
use App\Models\KbChunk;
use App\Models\FaqPair;

class ResponseGenerator
{
    /**
     * Generate response from search results using template-based approach
     */
    public function generateResponse(array $searchResults, array $faqResults, string $query, string $language = 'en'): array
    {
        // Check for FAQ match first (highest priority)
        if (!empty($faqResults)) {
            $bestFaq = $faqResults[0];
            return [
                'content' => $bestFaq['faq']->answer_md,
                'citations' => $this->formatFaqCitation($bestFaq['faq']),
                'confidence' => 0.0, // Will be calculated by ConfidenceCalculator
                'response_type' => 'faq',
                'source_count' => 1,
            ];
        }

        // Generate response from knowledge base chunks
        if (!empty($searchResults)) {
            return $this->generateKnowledgeBaseResponse($searchResults, $query, $language);
        }

        // No relevant information found
        return $this->generateFallbackResponse($query, $language);
    }

    /**
     * Generate response from knowledge base search results
     */
    private function generateKnowledgeBaseResponse(array $searchResults, string $query, string $language): array
    {
        $topResults = array_slice($searchResults, 0, 3); // Use top 3 results
        $combinedContent = [];
        $citations = [];
        $totalScore = 0;

        foreach ($topResults as $result) {
            $chunk = $result['chunk'];
            $content = $this->extractRelevantContent($chunk->text_md, $query);
            
            if (!empty($content)) {
                $combinedContent[] = $content;
                $citations[] = $this->formatKbCitation($chunk, $result['score']);
                $totalScore += $result['score'];
            }
        }

        if (empty($combinedContent)) {
            return $this->generateFallbackResponse($query, $language);
        }

        // Generate structured response
        $response = $this->structureResponse($combinedContent, $query, $language);
        $avgScore = $totalScore / count($topResults);
        
        return [
            'content' => $response,
            'citations' => $citations,
            'confidence' => 0.0, // Will be calculated by ConfidenceCalculator
            'response_type' => 'knowledge_base',
            'source_count' => count($citations),
        ];
    }

    /**
     * Extract relevant content from chunk based on query
     */
    private function extractRelevantContent(string $text, string $query): string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $queryTerms = $this->tokenizeQuery($query);
        $relevantSentences = [];

        foreach ($sentences as $sentence) {
            $sentenceTerms = $this->tokenizeQuery($sentence);
            $overlap = array_intersect($queryTerms, $sentenceTerms);
            
            // Include sentence if it has query term overlap
            if (count($overlap) > 0) {
                $relevantSentences[] = trim($sentence);
            }
        }

        // If no specific matches, return first few sentences
        if (empty($relevantSentences)) {
            $relevantSentences = array_slice($sentences, 0, 3);
        }

        return implode(' ', array_slice($relevantSentences, 0, 4)); // Limit to 4 sentences
    }

    /**
     * Structure response with introduction and formatting
     */
    private function structureResponse(array $contentPieces, string $query, string $language): string
    {
        $templates = $this->getResponseTemplates($language);
        
        // Choose appropriate intro based on query type
        $intro = $this->selectIntroTemplate($query, $templates);
        
        // Combine content pieces intelligently
        $mainContent = $this->combineContent($contentPieces);
        
        // Add conclusion if appropriate
        $conclusion = $this->generateConclusion($query, $templates);
        
        $response = $intro . "\n\n" . $mainContent;
        
        if ($conclusion) {
            $response .= "\n\n" . $conclusion;
        }
        
        return trim($response);
    }

    /**
     * Select appropriate intro template based on query type
     */
    private function selectIntroTemplate(string $query, array $templates): string
    {
        $query = strtolower($query);
        
        // Question words
        if (preg_match('/^(how|what|when|where|why|who)\b/', $query)) {
            return $templates['question_intro'];
        }
        
        // Problem-solving queries
        if (preg_match('/\b(problem|issue|error|fix|solve|troubleshoot)\b/', $query)) {
            return $templates['problem_intro'];
        }
        
        // Information requests
        if (preg_match('/\b(tell me|explain|describe|information about)\b/', $query)) {
            return $templates['info_intro'];
        }
        
        return $templates['default_intro'];
    }

    /**
     * Combine content pieces while avoiding repetition
     */
    private function combineContent(array $contentPieces): string
    {
        $combined = [];
        $seenSentences = [];
        
        foreach ($contentPieces as $content) {
            $sentences = preg_split('/(?<=[.!?])\s+/', $content, -1, PREG_SPLIT_NO_EMPTY);
            
            foreach ($sentences as $sentence) {
                $normalized = strtolower(trim($sentence));
                
                // Skip if we've seen a very similar sentence
                $isDuplicate = false;
                foreach ($seenSentences as $seen) {
                    if (levenshtein($normalized, $seen) < 10) { // Similar threshold
                        $isDuplicate = true;
                        break;
                    }
                }
                
                if (!$isDuplicate && !empty(trim($sentence))) {
                    $combined[] = trim($sentence);
                    $seenSentences[] = $normalized;
                }
            }
        }
        
        return implode(' ', $combined);
    }

    /**
     * Generate appropriate conclusion for the response
     */
    private function generateConclusion(string $query, array $templates): ?string
    {
        $query = strtolower($query);
        
        // Add help offer for problem-solving queries
        if (preg_match('/\b(problem|issue|error|help)\b/', $query)) {
            return $templates['help_conclusion'];
        }
        
        // Add follow-up suggestion for informational queries
        if (preg_match('/\b(how|what|when|where)\b/', $query)) {
            return $templates['info_conclusion'];
        }
        
        return null; // No conclusion needed
    }

    /**
     * Format FAQ citation
     */
    private function formatFaqCitation(FaqPair $faq): array
    {
        return [[
            'type' => 'faq',
            'title' => $faq->question,
            'source' => 'FAQ',
            'score' => 0.95,
        ]];
    }

    /**
     * Format knowledge base citation
     */
    private function formatKbCitation(KbChunk $chunk, float $score): array
    {
        return [
            'type' => 'document',
            'title' => $this->getDocumentTitle($chunk),
            'source' => $chunk->document->url_or_path ?? 'Uploaded Document',
            'confidence' => round($score, 2),
        ];
    }

    /**
     * Get document title from various sources
     */
    private function getDocumentTitle(KbChunk $chunk): string
    {
        $document = $chunk->document;
        
        // For URLs, extract page title or use domain
        if ($document->source_type === 'crawl') {
            $url = $document->url_or_path;
            $domain = parse_url($url, PHP_URL_HOST);
            return $domain ? "Page from " . $domain : "Web Page";
        }
        
        // For uploads, use filename
        if ($document->source_type === 'upload') {
            $path = $document->url_or_path;
            $filename = basename($path);
            return $filename ?: "Uploaded Document";
        }
        
        return "Knowledge Base";
    }

    /**
     * Generate fallback response when no relevant information is found
     */
    private function generateFallbackResponse(string $query, string $language): array
    {
        $templates = $this->getResponseTemplates($language);
        
        return [
            'content' => $templates['no_results'],
            'citations' => [],
            'confidence' => 0.1, // Fallback confidence can stay low
            'response_type' => 'fallback',
            'source_count' => 0,
        ];
    }

    /**
     * Get response templates by language
     */
    private function getResponseTemplates(string $language): array
    {
        $templates = [
            'en' => [
                'question_intro' => "Based on the available information:",
                'problem_intro' => "Here's what I found that might help:",
                'info_intro' => "According to the documentation:",
                'default_intro' => "Here's the relevant information:",
                'help_conclusion' => "If you need further assistance, please don't hesitate to ask.",
                'info_conclusion' => "Is there anything specific you'd like to know more about?",
                'no_results' => "I couldn't find specific information about your question in the knowledge base. Could you please rephrase your question or ask about something else?",
            ],
            'es' => [
                'question_intro' => "Basándome en la información disponible:",
                'problem_intro' => "Esto es lo que encontré que podría ayudar:",
                'info_intro' => "Según la documentación:",
                'default_intro' => "Aquí está la información relevante:",
                'help_conclusion' => "Si necesitas más ayuda, no dudes en preguntar.",
                'info_conclusion' => "¿Hay algo específico sobre lo que te gustaría saber más?",
                'no_results' => "No pude encontrar información específica sobre tu pregunta en la base de conocimientos. ¿Podrías reformular tu pregunta o preguntar sobre algo más?",
            ],
            'fr' => [
                'question_intro' => "Basé sur les informations disponibles:",
                'problem_intro' => "Voici ce que j'ai trouvé qui pourrait aider:",
                'info_intro' => "Selon la documentation:",
                'default_intro' => "Voici les informations pertinentes:",
                'help_conclusion' => "Si vous avez besoin d'aide supplémentaire, n'hésitez pas à demander.",
                'info_conclusion' => "Y a-t-il quelque chose de spécifique que vous aimeriez savoir?",
                'no_results' => "Je n'ai pas pu trouver d'informations spécifiques sur votre question dans la base de connaissances. Pourriez-vous reformuler votre question ou demander autre chose?",
            ],
        ];
        
        return $templates[$language] ?? $templates['en'];
    }

    /**
     * Simple tokenization for content extraction
     */
    private function tokenizeQuery(string $text): array
    {
        $text = strtolower($text);
        $text = preg_replace('/[^\w\s]/', ' ', $text);
        $tokens = array_filter(explode(' ', $text));
        return array_filter($tokens, fn($token) => strlen($token) > 2);
    }
}