<?php

namespace App\Services\Crawl;

use GuzzleHttp\Client;
use SimpleXMLElement;

class SitemapParser
{
    public function __construct(
        private Client $httpClient
    ) {}

    /**
     * Discover and parse sitemaps for a domain
     */
    public function discoverSitemaps(string $domain): array
    {
        $urls = [];
        $sitemapUrls = $this->getSitemapUrls($domain);

        foreach ($sitemapUrls as $sitemapUrl) {
            $discoveredUrls = $this->parseSitemap($sitemapUrl);
            $urls = array_merge($urls, $discoveredUrls);
        }

        return array_unique($urls);
    }

    /**
     * Get potential sitemap URLs for a domain
     */
    private function getSitemapUrls(string $domain): array
    {
        $domain = rtrim($domain, '/');
        $sitemapUrls = [];

        // Common sitemap locations
        $commonPaths = [
            '/sitemap.xml',
            '/sitemap_index.xml',
            '/sitemaps.xml',
            '/sitemap/sitemap.xml',
            '/sitemaps/sitemap.xml'
        ];

        foreach ($commonPaths as $path) {
            $sitemapUrls[] = $domain . $path;
        }

        // Check robots.txt for sitemap declarations
        $robotsSitemaps = $this->getSitemapsFromRobots($domain);
        $sitemapUrls = array_merge($sitemapUrls, $robotsSitemaps);

        return array_unique($sitemapUrls);
    }

    /**
     * Get sitemap URLs from robots.txt
     */
    private function getSitemapsFromRobots(string $domain): array
    {
        $sitemapUrls = [];
        
        try {
            $robotsUrl = rtrim($domain, '/') . '/robots.txt';
            $response = $this->httpClient->get($robotsUrl, [
                'timeout' => 10,
                'headers' => ['User-Agent' => 'Knowledge Base Crawler/1.0']
            ]);

            $robotsContent = $response->getBody()->getContents();
            
            // Parse sitemap entries from robots.txt
            if (preg_match_all('/^Sitemap:\s*(.+)$/mi', $robotsContent, $matches)) {
                foreach ($matches[1] as $sitemapUrl) {
                    $sitemapUrls[] = trim($sitemapUrl);
                }
            }

        } catch (\Exception $e) {
            // Robots.txt not found or not accessible - this is normal
        }

        return $sitemapUrls;
    }

    /**
     * Parse a sitemap XML file and extract URLs
     */
    private function parseSitemap(string $sitemapUrl): array
    {
        $urls = [];

        try {
            $response = $this->httpClient->get($sitemapUrl, [
                'timeout' => 30,
                'headers' => ['User-Agent' => 'Knowledge Base Crawler/1.0']
            ]);

            $xmlContent = $response->getBody()->getContents();
            
            // Parse XML
            $xml = new SimpleXMLElement($xmlContent);
            
            // Handle sitemap index files (containing multiple sitemaps)
            if (isset($xml->sitemap)) {
                foreach ($xml->sitemap as $sitemap) {
                    if (isset($sitemap->loc)) {
                        $subSitemapUrls = $this->parseSitemap((string)$sitemap->loc);
                        $urls = array_merge($urls, $subSitemapUrls);
                    }
                }
            }
            
            // Handle regular sitemap files (containing URLs)
            if (isset($xml->url)) {
                foreach ($xml->url as $url) {
                    if (isset($url->loc)) {
                        $urlString = (string)$url->loc;
                        
                        // Basic URL validation
                        if (filter_var($urlString, FILTER_VALIDATE_URL)) {
                            $urls[] = $urlString;
                        }
                    }
                }
            }

        } catch (\Exception $e) {
            // Sitemap not found or not parseable - log but continue
        }

        return $urls;
    }

    /**
     * Filter URLs based on content type and patterns
     */
    public function filterRelevantUrls(array $urls): array
    {
        $filteredUrls = [];
        
        // Patterns for URLs likely to contain useful content
        $includePatterns = [
            '/\/blog\//',
            '/\/article\//',
            '/\/post\//',
            '/\/doc\//',
            '/\/help\//',
            '/\/support\//',
            '/\/guide\//',
            '/\/tutorial\//',
            '/\/faq\//',
            '/\/knowledge/',
        ];

        // Patterns for URLs to exclude
        $excludePatterns = [
            '/\/admin\//',
            '/\/login\//',
            '/\/register\//',
            '/\/cart\//',
            '/\/checkout\//',
            '/\/account\//',
            '/\/api\//',
            '/\.(jpg|jpeg|png|gif|pdf|doc|docx|zip|rar)$/i',
            '/\/feed\//',
            '/\/rss\//',
            '/\/xml\//',
        ];

        foreach ($urls as $url) {
            // Skip if matches exclude patterns
            $shouldExclude = false;
            foreach ($excludePatterns as $pattern) {
                if (preg_match($pattern, $url)) {
                    $shouldExclude = true;
                    break;
                }
            }
            
            if ($shouldExclude) {
                continue;
            }

            // Include if matches include patterns, or include all if no specific patterns match
            $shouldInclude = empty($includePatterns);
            foreach ($includePatterns as $pattern) {
                if (preg_match($pattern, $url)) {
                    $shouldInclude = true;
                    break;
                }
            }

            if ($shouldInclude) {
                $filteredUrls[] = $url;
            }
        }

        return array_unique($filteredUrls);
    }

    /**
     * Get crawling recommendations for a domain
     */
    public function getCrawlRecommendations(string $domain): array
    {
        $allUrls = $this->discoverSitemaps($domain);
        $relevantUrls = $this->filterRelevantUrls($allUrls);

        return [
            'total_discovered' => count($allUrls),
            'recommended_urls' => array_slice($relevantUrls, 0, 100), // Limit to 100 URLs
            'url_patterns' => $this->analyzeUrlPatterns($relevantUrls),
            'estimated_pages' => min(count($relevantUrls), 100),
        ];
    }

    /**
     * Analyze URL patterns to understand site structure
     */
    private function analyzeUrlPatterns(array $urls): array
    {
        $patterns = [];
        
        foreach ($urls as $url) {
            $path = parse_url($url, PHP_URL_PATH);
            
            if ($path) {
                // Extract first path segment
                $pathParts = explode('/', trim($path, '/'));
                if (!empty($pathParts[0])) {
                    $pattern = '/' . $pathParts[0] . '/';
                    $patterns[$pattern] = ($patterns[$pattern] ?? 0) + 1;
                }
            }
        }

        arsort($patterns);
        return array_slice($patterns, 0, 10); // Top 10 patterns
    }
}