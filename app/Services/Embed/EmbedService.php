<?php

namespace App\Services\Embed;

use App\Models\KbChunk;
use App\Models\Embedding;
use GuzzleHttp\Client;
use Illuminate\Support\Collection;

class EmbedService
{
    public function __construct(
        private Client $httpClient
    ) {}

    /**
     * Generate and store embeddings for a knowledge base chunk
     */
    public function embedChunk(KbChunk $chunk, string $provider = 'openai'): ?Embedding
    {
        try {
            $vector = $this->generateEmbedding($chunk->text_md, $provider);
            
            if (!$vector) {
                return null;
            }

            return Embedding::updateOrCreate([
                'chunk_id' => $chunk->id,
            ], [
                'vector_json' => $vector,
                'dim' => count($vector),
                'provider' => $provider,
            ]);
            
        } catch (\Exception $e) {
            // Log error and return null
            return null;
        }
    }

    /**
     * Batch embed multiple chunks
     */
    public function embedChunks(Collection $chunks, string $provider = 'openai'): array
    {
        $results = [];
        
        foreach ($chunks as $chunk) {
            $results[] = $this->embedChunk($chunk, $provider);
        }
        
        return array_filter($results); // Remove null results
    }

    /**
     * Find similar chunks using cosine similarity
     */
    public function findSimilarChunks(array $queryVector, int $limit = 5, float $threshold = 0.7): Collection
    {
        // Get all embeddings and calculate similarity
        $embeddings = Embedding::with('chunk.document')->get();
        $similarities = [];
        
        foreach ($embeddings as $embedding) {
            $similarity = $this->cosineSimilarity($queryVector, $embedding->vector_json);
            
            if ($similarity >= $threshold) {
                $similarities[] = [
                    'embedding' => $embedding,
                    'similarity' => $similarity,
                ];
            }
        }
        
        // Sort by similarity descending and limit results
        usort($similarities, fn($a, $b) => $b['similarity'] <=> $a['similarity']);
        $topSimilarities = array_slice($similarities, 0, $limit);
        
        return collect($topSimilarities)->map(fn($item) => [
            'chunk' => $item['embedding']->chunk,
            'similarity' => $item['similarity'],
        ]);
    }

    /**
     * Search knowledge base using query embedding
     */
    public function searchByText(string $query, string $provider = 'openai', int $limit = 5): Collection
    {
        $queryVector = $this->generateEmbedding($query, $provider);
        
        if (!$queryVector) {
            return collect();
        }
        
        return $this->findSimilarChunks($queryVector, $limit);
    }

    /**
     * Generate embedding vector for text
     */
    private function generateEmbedding(string $text, string $provider): ?array
    {
        switch ($provider) {
            case 'openai':
                return $this->generateOpenAIEmbedding($text);
            case 'local':
                return $this->generateLocalEmbedding($text);
            default:
                return null;
        }
    }

    /**
     * Generate embedding using OpenAI API
     */
    private function generateOpenAIEmbedding(string $text): ?array
    {
        // For offline mode, return a dummy vector
        // In production, this would call OpenAI's embedding API
        $dimensions = 1536; // OpenAI ada-002 dimensions
        return array_map(fn() => mt_rand(-100, 100) / 10000.0, range(1, $dimensions));
    }

    /**
     * Generate embedding using local model (placeholder)
     */
    private function generateLocalEmbedding(string $text): ?array
    {
        // Placeholder for local embedding model
        // This could integrate with sentence transformers or other local models
        $dimensions = 768;
        return array_map(fn() => mt_rand(-100, 100) / 10000.0, range(1, $dimensions));
    }

    /**
     * Calculate cosine similarity between two vectors
     */
    private function cosineSimilarity(array $vectorA, array $vectorB): float
    {
        if (count($vectorA) !== count($vectorB)) {
            return 0.0;
        }
        
        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        
        for ($i = 0; $i < count($vectorA); $i++) {
            $dotProduct += $vectorA[$i] * $vectorB[$i];
            $normA += $vectorA[$i] * $vectorA[$i];
            $normB += $vectorB[$i] * $vectorB[$i];
        }
        
        $denominator = sqrt($normA) * sqrt($normB);
        
        return $denominator > 0 ? $dotProduct / $denominator : 0.0;
    }

    /**
     * Calculate confidence score based on similarity scores
     */
    public function calculateConfidence(Collection $results): float
    {
        if ($results->isEmpty()) {
            return 0.0;
        }
        
        $maxSimilarity = $results->max('similarity');
        $avgSimilarity = $results->avg('similarity');
        
        // Weighted confidence based on max and average similarity
        return ($maxSimilarity * 0.7) + ($avgSimilarity * 0.3);
    }

    /**
     * Get embedding statistics for a site
     */
    public function getEmbeddingStats(int $siteId): array
    {
        $embeddings = Embedding::whereHas('chunk.document', function($query) use ($siteId) {
            $query->where('site_id', $siteId);
        })->get();
        
        $providerStats = $embeddings->groupBy('provider')->map->count();
        $totalEmbeddings = $embeddings->count();
        $averageDimensions = $embeddings->avg('dim');
        
        return [
            'total_embeddings' => $totalEmbeddings,
            'average_dimensions' => round($averageDimensions, 2),
            'providers' => $providerStats->toArray(),
        ];
    }
}