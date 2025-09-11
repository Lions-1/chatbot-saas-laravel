<?php

namespace App\Services\Chat;

class ConfidenceCalculator
{
    /**
     * Calculate overall confidence score for a RAG response
     */
    public function calculateOverallConfidence(array $searchResults, array $faqResults, string $query): float
    {
        $searchConfidence = $this->calculateSearchConfidence($searchResults, $query);
        $faqConfidence = $this->calculateFaqConfidence($faqResults, $query);
        $queryComplexity = $this->analyzeQueryComplexity($query);
        
        // Weight FAQ results higher as they're manually curated
        $weightedScore = ($faqConfidence * 0.6) + ($searchConfidence * 0.4);
        
        // Adjust for query complexity
        $complexityAdjustment = $this->getComplexityAdjustment($queryComplexity);
        
        return min(1.0, max(0.0, $weightedScore * $complexityAdjustment));
    }

    /**
     * Calculate confidence for search results
     */
    private function calculateSearchConfidence(array $results, string $query): float
    {
        if (empty($results)) {
            return 0.0;
        }

        $scores = array_column($results, 'score');
        $maxScore = max($scores);
        $avgScore = array_sum($scores) / count($scores);
        
        // Term coverage analysis
        $queryTerms = $this->tokenizeQuery($query);
        $coverage = $this->calculateTermCoverage($queryTerms, $results);
        
        // Result diversity (different sources)
        $diversity = $this->calculateSourceDiversity($results);
        
        // Weighted confidence
        return ($maxScore * 0.4) + ($avgScore * 0.2) + ($coverage * 0.3) + ($diversity * 0.1);
    }

    /**
     * Calculate confidence for FAQ results
     */
    private function calculateFaqConfidence(array $faqResults, string $query): float
    {
        if (empty($faqResults)) {
            return 0.0;
        }

        $bestScore = $faqResults[0]['score'] ?? 0.0;
        
        // FAQ confidence is boosted because they're manually curated
        return min(1.0, $bestScore + 0.2);
    }

    /**
     * Analyze query complexity to adjust confidence
     */
    private function analyzeQueryComplexity(string $query): string
    {
        $wordCount = str_word_count($query);
        $questionWords = preg_match_all('/\b(how|what|when|where|why|who|which)\b/i', $query);
        $hasNegation = preg_match('/\b(not|don\'t|can\'t|won\'t|isn\'t|aren\'t)\b/i', $query);
        
        if ($wordCount <= 3) {
            return 'simple';
        } elseif ($wordCount <= 8 && $questionWords && !$hasNegation) {
            return 'moderate';
        } elseif ($hasNegation || $wordCount > 15) {
            return 'complex';
        }
        
        return 'moderate';
    }

    /**
     * Get confidence adjustment based on query complexity
     */
    private function getComplexityAdjustment(string $complexity): float
    {
        return match($complexity) {
            'simple' => 1.1,      // Boost simple queries
            'moderate' => 1.0,    // No adjustment
            'complex' => 0.85,    // Reduce confidence for complex queries
            default => 1.0
        };
    }

    /**
     * Calculate term coverage in search results
     */
    private function calculateTermCoverage(array $queryTerms, array $results): float
    {
        if (empty($queryTerms)) {
            return 0.0;
        }

        $foundTerms = [];
        
        foreach ($results as $result) {
            $text = strtolower($result['text'] ?? '');
            foreach ($queryTerms as $term) {
                if (str_contains($text, $term)) {
                    $foundTerms[$term] = true;
                }
            }
        }
        
        return count($foundTerms) / count($queryTerms);
    }

    /**
     * Calculate source diversity of results
     */
    private function calculateSourceDiversity(array $results): float
    {
        if (empty($results)) {
            return 0.0;
        }

        $sources = [];
        foreach ($results as $result) {
            $source = $result['document_title'] ?? 'unknown';
            $sources[$source] = true;
        }
        
        // Normalize diversity score (more sources = higher confidence)
        $diversityRatio = count($sources) / count($results);
        return min(1.0, $diversityRatio * 1.5);
    }

    /**
     * Simple query tokenization
     */
    private function tokenizeQuery(string $query): array
    {
        $text = strtolower($query);
        $text = preg_replace('/[^\w\s]/', ' ', $text);
        $tokens = array_filter(explode(' ', $text));
        
        // Remove stop words
        $stopWords = ['the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by'];
        $tokens = array_diff($tokens, $stopWords);
        
        return array_filter($tokens, fn($token) => strlen($token) > 2);
    }

    /**
     * Calculate confidence degradation over conversation length
     */
    public function adjustForConversationContext(float $baseConfidence, int $messageCount): float
    {
        // Slightly reduce confidence for very long conversations
        // as context may become less relevant
        if ($messageCount > 20) {
            return $baseConfidence * 0.95;
        } elseif ($messageCount > 10) {
            return $baseConfidence * 0.98;
        }
        
        return $baseConfidence;
    }
}