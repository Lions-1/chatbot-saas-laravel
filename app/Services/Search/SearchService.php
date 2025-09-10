<?php

namespace App\Services\Search;

use App\Models\KbChunk;
use App\Models\FaqPair;
use App\Models\Site;

class SearchService
{
    /**
     * Search knowledge base using TF-IDF for offline mode
     */
    public function searchKnowledgeBase(Site $site, string $query, string $language = 'en', int $limit = 5): array
    {
        // Get all knowledge base chunks for the site
        $chunks = KbChunk::whereHas('document', function($q) use ($site, $language) {
            $q->where('site_id', $site->id)
              ->where('lang', $language);
        })->with('document')->get();
        
        if ($chunks->isEmpty()) {
            return [];
        }
        
        // Preprocess query and documents
        $queryTerms = $this->tokenizeAndNormalize($query);
        $documents = $chunks->map(function($chunk) {
            return [
                'chunk' => $chunk,
                'terms' => $this->tokenizeAndNormalize($chunk->text_md),
                'text' => $chunk->text_md,
            ];
        });
        
        // Calculate TF-IDF scores
        $scores = $this->calculateTfIdfScores($queryTerms, $documents);
        
        // Sort by relevance score and limit results
        $sortedResults = collect($scores)
            ->sortByDesc('score')
            ->take($limit)
            ->filter(fn($result) => $result['score'] > 0.01) // Minimum relevance threshold
            ->values()
            ->toArray();
        
        return $sortedResults;
    }

    /**
     * Search FAQ pairs with exact/fuzzy matching
     */
    public function searchFaqPairs(Site $site, string $query, string $language = 'en'): ?FaqPair
    {
        return FaqPair::where('site_id', $site->id)
            ->where('language', $language)
            ->where(function ($q) use ($query) {
                $q->where('question', 'LIKE', "%{$query}%")
                  ->orWhere('answer_md', 'LIKE', "%{$query}%");
            })
            ->first();
    }

    /**
     * Calculate confidence score for search results
     */
    public function calculateConfidence(array $results, string $query): float
    {
        if (empty($results)) {
            return 0.0;
        }
        
        $scores = array_column($results, 'score');
        $maxScore = max($scores);
        $avgScore = array_sum($scores) / count($scores);
        
        // Coverage: how many query terms were found
        $queryTerms = $this->tokenizeAndNormalize($query);
        $foundTerms = 0;
        
        foreach ($results as $result) {
            $documentTerms = $this->tokenizeAndNormalize($result['text'] ?? '');
            foreach ($queryTerms as $term) {
                if (in_array($term, $documentTerms)) {
                    $foundTerms++;
                    break; // Count each term only once per document
                }
            }
        }
        
        $coverage = count($queryTerms) > 0 ? $foundTerms / count($queryTerms) : 0;
        
        // Weighted confidence calculation
        return ($maxScore * 0.4) + ($avgScore * 0.3) + ($coverage * 0.3);
    }
    
    /**
     * Tokenize and normalize text for search processing
     */
    private function tokenizeAndNormalize(string $text): array
    {
        // Convert to lowercase and remove special characters
        $text = strtolower($text);
        $text = preg_replace('/[^\w\s]/', ' ', $text);
        
        // Split into tokens
        $tokens = array_filter(explode(' ', $text));
        
        // Remove stop words
        $stopWords = $this->getStopWords();
        $tokens = array_diff($tokens, $stopWords);
        
        // Remove very short words
        $tokens = array_filter($tokens, fn($token) => strlen($token) > 2);
        
        return array_values($tokens);
    }
    
    /**
     * Calculate TF-IDF scores for documents
     */
    private function calculateTfIdfScores(array $queryTerms, $documents): array
    {
        $scores = [];
        $documentCount = $documents->count();
        
        // Calculate document frequency for each query term
        $documentFreq = [];
        foreach ($queryTerms as $term) {
            $documentFreq[$term] = $documents->filter(function($doc) use ($term) {
                return in_array($term, $doc['terms']);
            })->count();
        }
        
        // Calculate TF-IDF score for each document
        foreach ($documents as $doc) {
            $score = 0.0;
            $documentTerms = $doc['terms'];
            $termFreq = array_count_values($documentTerms);
            $documentLength = count($documentTerms);
            
            foreach ($queryTerms as $term) {
                if (!isset($termFreq[$term]) || $documentFreq[$term] == 0) {
                    continue;
                }
                
                // Term Frequency (TF)
                $tf = $termFreq[$term] / $documentLength;
                
                // Inverse Document Frequency (IDF)
                $idf = log($documentCount / $documentFreq[$term]);
                
                // TF-IDF score
                $score += $tf * $idf;
            }
            
            $scores[] = [
                'chunk' => $doc['chunk'],
                'score' => $score,
                'text' => $doc['text'],
                'document_title' => $doc['chunk']->document->url_or_path ?? 'Unknown',
            ];
        }
        
        return $scores;
    }
    
    /**
     * Get list of stop words to exclude from search
     */
    private function getStopWords(): array
    {
        return [
            'the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by',
            'is', 'are', 'was', 'were', 'be', 'been', 'being', 'have', 'has', 'had',
            'do', 'does', 'did', 'will', 'would', 'could', 'should', 'may', 'might',
            'a', 'an', 'this', 'that', 'these', 'those', 'i', 'you', 'he', 'she', 'it',
            'we', 'they', 'me', 'him', 'her', 'us', 'them', 'my', 'your', 'his', 'her',
            'its', 'our', 'their', 'not', 'no', 'yes', 'can', 'cannot', 'cant'
        ];
    }
    
    /**
     * Enhanced FAQ search with fuzzy matching and ranking
     */
    public function searchFaqPairsEnhanced(Site $site, string $query, string $language = 'en', int $limit = 3): array
    {
        $faqPairs = FaqPair::where('site_id', $site->id)
            ->where('language', $language)
            ->get();
        
        if ($faqPairs->isEmpty()) {
            return [];
        }
        
        $queryTerms = $this->tokenizeAndNormalize($query);
        $results = [];
        
        foreach ($faqPairs as $faq) {
            // Calculate relevance score for question
            $questionScore = $this->calculateTextSimilarity($queryTerms, $faq->question);
            $answerScore = $this->calculateTextSimilarity($queryTerms, $faq->answer_md) * 0.5; // Answer gets less weight
            
            $totalScore = $questionScore + $answerScore;
            
            if ($totalScore > 0.1) { // Minimum threshold
                $results[] = [
                    'faq' => $faq,
                    'score' => $totalScore,
                    'match_type' => $questionScore > $answerScore ? 'question' : 'answer'
                ];
            }
        }
        
        // Sort by score and limit results
        usort($results, fn($a, $b) => $b['score'] <=> $a['score']);
        
        return array_slice($results, 0, $limit);
    }
    
    /**
     * Calculate text similarity using term overlap
     */
    private function calculateTextSimilarity(array $queryTerms, string $text): float
    {
        $textTerms = $this->tokenizeAndNormalize($text);
        
        if (empty($queryTerms) || empty($textTerms)) {
            return 0.0;
        }
        
        $intersection = array_intersect($queryTerms, $textTerms);
        $union = array_unique(array_merge($queryTerms, $textTerms));
        
        // Jaccard similarity with boost for exact phrase matches
        $jaccardScore = count($intersection) / count($union);
        
        // Check for phrase matches (consecutive terms)
        $phraseBoost = 0.0;
        $queryString = implode(' ', $queryTerms);
        $textString = implode(' ', $textTerms);
        
        if (str_contains($textString, $queryString)) {
            $phraseBoost = 0.5;
        }
        
        return min(1.0, $jaccardScore + $phraseBoost);
    }
}