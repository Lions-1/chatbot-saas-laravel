<?php

namespace App\Services\Crawl;

use App\Models\Site;
use App\Models\KbDocument;
use App\Models\KbChunk;
use App\Services\Security\SecurityService;
use GuzzleHttp\Client;
use Symfony\Component\DomCrawler\Crawler;

class CrawlService
{
    public function __construct(
        private Client $httpClient,
        private SecurityService $securityService
    ) {}

    /**
     * Crawl a website starting from seed URLs with security validation
     */
    public function crawlSite(Site $site, array $seedUrls, array $allowedDomains = []): array
    {
        $results = [];
        $rateLimitKey = "crawl:{$site->id}";
        
        foreach ($seedUrls as $url) {
            // Check rate limit
            if ($this->securityService->checkRateLimit($rateLimitKey, 'api_request')) {
                $this->securityService->logSecurityEvent('crawl_rate_limit_exceeded', [
                    'site_id' => $site->id,
                    'url' => $url
                ]);
                continue;
            }
            
            $this->securityService->hitRateLimit($rateLimitKey, 'api_request');
            $results[] = $this->crawlUrl($site, $url, $allowedDomains);
        }
        
        return array_filter($results); // Remove null results
    }

    /**
     * Crawl a single URL with comprehensive security and content processing
     */
    public function crawlUrl(Site $site, string $url, array $allowedDomains = []): ?KbDocument
    {
        // 1. Security validation
        if (!$this->validateUrl($url, $allowedDomains)) {
            $this->securityService->logSecurityEvent('invalid_crawl_url', [
                'site_id' => $site->id,
                'url' => $url
            ]);
            return null;
        }
        
        try {
            // 2. Fetch content with security headers
            $response = $this->httpClient->get($url, [
                'headers' => [
                    'User-Agent' => 'Knowledge Base Crawler/1.0',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ],
                'timeout' => 30,
                'allow_redirects' => ['max' => 3],
            ]);
            
            $content = $response->getBody()->getContents();
            $contentType = $response->getHeaderLine('Content-Type');
            
            // 3. Validate content type
            if (!str_contains($contentType, 'text/html')) {
                return null;
            }
            
            // 4. Extract main content
            $extractedContent = $this->extractMainContent($content);
            
            // 5. Security check on extracted content
            if ($this->securityService->containsSuspiciousContent($extractedContent)) {
                $this->securityService->logSecurityEvent('suspicious_content_found', [
                    'site_id' => $site->id,
                    'url' => $url
                ]);
                return null;
            }
            
            // 6. Create or update document
            $document = KbDocument::updateOrCreate([
                'site_id' => $site->id,
                'url_or_path' => $url,
            ], [
                'source_type' => 'crawl',
                'status' => 'processing',
                'lang' => $this->detectLanguage($extractedContent),
                'hash' => md5($extractedContent),
                'fetched_at' => now(),
            ]);
            
            // 7. Process content into chunks
            $this->processContentIntoChunks($document, $extractedContent);
            
            // 8. Mark as processed
            $document->update(['status' => 'processed']);
            
            return $document;
            
        } catch (\Exception $e) {
            // Log error and mark as failed
            $this->securityService->logSecurityEvent('crawl_error', [
                'site_id' => $site->id,
                'url' => $url,
                'error' => $e->getMessage()
            ]);
            
            // Create failed document record
            KbDocument::updateOrCreate([
                'site_id' => $site->id,
                'url_or_path' => $url,
            ], [
                'source_type' => 'crawl',
                'status' => 'failed',
                'fetched_at' => now(),
            ]);
            
            return null;
        }
    }

    /**
     * Enhanced content extraction using Symfony DomCrawler
     */
    private function extractMainContent(string $html): string
    {
        // Validate input
        if (empty($html) || !is_string($html)) {
            return '';
        }
        
        try {
            // Initialize crawler with error handling
            $crawler = new Crawler($html);
            
            // Remove unwanted elements safely
            $unwantedSelectors = [
                'script', 'style', 'nav', 'header', 'footer',
                '.navigation', '.sidebar', '.menu', '.ads',
                '#comments', '.comment', '.social-share'
            ];
            
            foreach ($unwantedSelectors as $selector) {
                try {
                    $crawler->filter($selector)->each(function (Crawler $node) {
                        try {
                            $domNode = $node->getNode(0);
                            if ($domNode && $domNode->parentNode) {
                                $domNode->parentNode->removeChild($domNode);
                            }
                        } catch (\Exception $nodeException) {
                            // Silently continue if node removal fails
                        }
                    });
                } catch (\Exception $filterException) {
                    // Continue if selector filtering fails
                    continue;
                }
            }
            
            // Extract main content areas with fallback handling
            $contentSelectors = [
                'main', 'article', '.content', '#content',
                '.main-content', '.post-content', '.entry-content'
            ];
            
            foreach ($contentSelectors as $selector) {
                try {
                    $mainContent = $crawler->filter($selector);
                    if ($mainContent->count() > 0) {
                        $extractedText = $mainContent->text();
                        if (!empty($extractedText)) {
                            return $this->cleanText($extractedText);
                        }
                    }
                } catch (\Exception $contentException) {
                    // Continue to next selector if this one fails
                    continue;
                }
            }
            
            // Fallback: extract body content
            try {
                $body = $crawler->filter('body');
                if ($body->count() > 0) {
                    $bodyText = $body->text();
                    if (!empty($bodyText)) {
                        return $this->cleanText($bodyText);
                    }
                }
            } catch (\Exception $bodyException) {
                // Continue to ultimate fallback
            }
            
            // Ultimate fallback: strip all HTML tags
            $strippedContent = strip_tags($html);
            return $this->cleanText($strippedContent);
            
        } catch (\Exception $crawlerException) {
            // Complete fallback to simple tag stripping if DOM parsing fails entirely
            try {
                $strippedContent = strip_tags($html);
                return $this->cleanText($strippedContent);
            } catch (\Exception $finalException) {
                // Last resort: return empty string if all processing fails
                return '';
            }
        }
    }

    /**
     * Clean and normalize extracted text
     */
    private function cleanText(string $text): string
    {
        // Remove extra whitespace and normalize
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        // Remove unwanted characters
        $text = preg_replace('/[^\p{L}\p{N}\p{P}\p{S}\s]/u', '', $text);
        
        return $text;
    }

    /**
     * Process content into manageable chunks
     */
    private function processContentIntoChunks(KbDocument $document, string $content): void
    {
        // Delete existing chunks for this document
        KbChunk::where('doc_id', $document->id)->delete();
        
        // Split content into chunks (approximately 500 words each)
        $sentences = preg_split('/(?<=[.!?])\s+/', $content, -1, PREG_SPLIT_NO_EMPTY);
        $chunks = [];
        $currentChunk = '';
        $wordCount = 0;
        $maxWords = 500;
        $ordinal = 1;
        
        foreach ($sentences as $sentence) {
            $sentenceWords = str_word_count($sentence);
            
            if ($wordCount + $sentenceWords > $maxWords && !empty($currentChunk)) {
                // Save current chunk
                $chunks[] = [
                    'doc_id' => $document->id,
                    'ordinal' => $ordinal++,
                    'text_md' => trim($currentChunk),
                    'tokens' => $wordCount,
                    'lang' => $document->lang,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                $currentChunk = $sentence;
                $wordCount = $sentenceWords;
            } else {
                $currentChunk .= ' ' . $sentence;
                $wordCount += $sentenceWords;
            }
        }
        
        // Save final chunk
        if (!empty($currentChunk)) {
            $chunks[] = [
                'doc_id' => $document->id,
                'ordinal' => $ordinal,
                'text_md' => trim($currentChunk),
                'tokens' => $wordCount,
                'lang' => $document->lang,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        
        // Batch insert chunks
        if (!empty($chunks)) {
            KbChunk::insert($chunks);
        }
    }

    /**
     * Validate URL for security and domain restrictions
     */
    private function validateUrl(string $url, array $allowedDomains = []): bool
    {
        // Basic URL validation
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        $parsedUrl = parse_url($url);
        if (!$parsedUrl || !isset($parsedUrl['host'])) {
            return false;
        }
        
        // Check protocol
        $scheme = $parsedUrl['scheme'] ?? '';
        if (!in_array($scheme, ['http', 'https'])) {
            return false;
        }
        
        // Check domain restrictions if specified
        if (!empty($allowedDomains)) {
            $host = $parsedUrl['host'];
            $isAllowed = false;
            
            foreach ($allowedDomains as $domain) {
                if ($this->securityService->domainMatches($host, $domain)) {
                    $isAllowed = true;
                    break;
                }
            }
            
            if (!$isAllowed) {
                return false;
            }
        }
        
        // Check for suspicious URLs
        $suspiciousPatterns = [
            '/malware/', '/phishing/', '/spam/', '/adult/',
            '/\.exe$/', '/\.bat$/', '/\.scr$/'
        ];
        
        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $url)) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Simple language detection based on common words
     */
    private function detectLanguage(string $text): string
    {
        $sample = substr(strtolower($text), 0, 1000);
        
        // Language indicators (very basic detection)
        $languageIndicators = [
            'en' => ['the', 'and', 'for', 'are', 'but', 'not', 'you', 'all', 'can', 'had', 'was', 'one', 'our'],
            'es' => ['que', 'los', 'del', 'las', 'una', 'con', 'por', 'para', 'como', 'más', 'pero', 'sus'],
            'fr' => ['que', 'les', 'des', 'une', 'sur', 'avec', 'ses', 'pour', 'son', 'une', 'par', 'tout'],
        ];
        
        $scores = [];
        
        foreach ($languageIndicators as $lang => $words) {
            $score = 0;
            foreach ($words as $word) {
                $score += substr_count($sample, ' ' . $word . ' ');
            }
            $scores[$lang] = $score;
        }
        
        // Return language with highest score, default to English
        arsort($scores);
        $detectedLang = array_key_first($scores);
        
        return $scores[$detectedLang] > 0 ? $detectedLang : 'en';
    }

    /**
     * Get crawling statistics for a site
     */
    public function getCrawlStats(Site $site): array
    {
        $totalDocs = KbDocument::where('site_id', $site->id)
            ->where('source_type', 'crawl')
            ->count();
            
        $processedDocs = KbDocument::where('site_id', $site->id)
            ->where('source_type', 'crawl')
            ->where('status', 'processed')
            ->count();
            
        $failedDocs = KbDocument::where('site_id', $site->id)
            ->where('source_type', 'crawl')
            ->where('status', 'failed')
            ->count();
            
        $totalChunks = KbChunk::whereHas('document', function($query) use ($site) {
            $query->where('site_id', $site->id)
                  ->where('source_type', 'crawl');
        })->count();
        
        return [
            'total_documents' => $totalDocs,
            'processed_documents' => $processedDocs,
            'failed_documents' => $failedDocs,
            'success_rate' => $totalDocs > 0 ? round(($processedDocs / $totalDocs) * 100, 2) : 0,
            'total_chunks' => $totalChunks,
        ];
    }
}