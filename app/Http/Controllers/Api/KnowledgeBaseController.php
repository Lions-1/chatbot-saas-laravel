<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\KbDocument;
use App\Models\FaqPair;
use App\Services\Crawl\CrawlService;
use App\Services\Crawl\DocumentProcessor;
use App\Services\Crawl\SitemapParser;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class KnowledgeBaseController extends Controller
{
    public function __construct(
        private CrawlService $crawlService,
        private DocumentProcessor $documentProcessor,
        private SitemapParser $sitemapParser
    ) {}

    /**
     * Get knowledge base documents
     * GET /api/admin/kb/documents
     */
    public function documents(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
        ]);

        $documents = KbDocument::where('site_id', $validated['site_id'])
                              ->with('chunks')
                              ->paginate(20);

        return response()->json($documents);
    }

    /**
     * Start crawling process
     * POST /api/admin/kb/crawl
     */
    public function crawl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'urls' => 'sometimes|array|min:1',
            'urls.*' => 'required|url|max:500',
            'domain' => 'sometimes|string|max:255',
            'use_sitemap' => 'sometimes|boolean',
        ]);

        $site = Site::findOrFail($validated['site_id']);
        $urlsToCrawl = [];

        // If domain provided and use_sitemap is true, discover URLs from sitemap
        if (isset($validated['domain']) && ($validated['use_sitemap'] ?? false)) {
            $sitemapUrls = $this->sitemapParser->discoverSitemaps($validated['domain']);
            $relevantUrls = $this->sitemapParser->filterRelevantUrls($sitemapUrls);
            $urlsToCrawl = array_merge($urlsToCrawl, array_slice($relevantUrls, 0, 50)); // Limit to 50 URLs
        }

        // Add manually specified URLs
        if (isset($validated['urls'])) {
            $urlsToCrawl = array_merge($urlsToCrawl, $validated['urls']);
        }

        if (empty($urlsToCrawl)) {
            return response()->json([
                'status' => 'error',
                'message' => 'No URLs to crawl. Provide URLs or enable sitemap discovery.'
            ], 400);
        }

        $urlsToCrawl = array_unique($urlsToCrawl);
        $this->crawlService->crawlSite($site, $urlsToCrawl);

        return response()->json([
            'status' => 'success',
            'message' => 'Crawling started',
            'urls_count' => count($urlsToCrawl),
            'urls' => array_slice($urlsToCrawl, 0, 10) // Show first 10 URLs
        ]);
    }

    /**
     * Discover URLs from sitemap
     * POST /api/admin/kb/discover
     */
    public function discover(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => 'required|string|max:255',
        ]);

        $recommendations = $this->sitemapParser->getCrawlRecommendations($validated['domain']);

        return response()->json($recommendations);
    }

    /**
     * Upload knowledge base files
     * POST /api/admin/kb/upload
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'files' => 'required|array|min:1',
            'files.*' => 'required|file|mimes:pdf,csv,md,txt|max:10240',
        ]);

        $site = Site::findOrFail($validated['site_id']);
        $uploadedFiles = [];

        $files = $request->file('files');
        if (!$files || !is_array($files)) {
            return response()->json([
                'status' => 'error',
                'message' => 'No files provided'
            ], 422);
        }

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue; // Skip invalid files
            }
            $path = $file->store('uploads');
            
            $document = KbDocument::create([
                'site_id' => $site->id,
                'source_type' => 'upload',
                'url_or_path' => $path,
                'status' => 'pending',
                'lang' => 'en',
                'hash' => md5_file($file->getPathname()),
                'fetched_at' => now(),
            ]);

            // Process the uploaded document content
            $this->documentProcessor->processUploadedDocument($document);

            $uploadedFiles[] = $document;
        }

        return response()->json(['status' => 'success', 'files' => $uploadedFiles]);
    }

    /**
     * Delete knowledge base document
     */
    public function deleteDocument(KbDocument $document): JsonResponse
    {
        $document->delete();
        return response()->json(['status' => 'success']);
    }

    // FAQ Management
    public function faqList(Request $request): JsonResponse
    {
        $validated = $request->validate(['site_id' => 'required|integer|exists:sites,id']);
        $faqs = FaqPair::where('site_id', $validated['site_id'])->paginate(20);
        return response()->json($faqs);
    }

    public function createFaq(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'question' => 'required|string|max:1000',
            'answer_md' => 'required|string|max:5000',
            'language' => 'required|string|max:10',
            'tags' => 'sometimes|array',
        ]);

        $faq = FaqPair::create($validated);
        return response()->json($faq, 201);
    }

    public function updateFaq(Request $request, FaqPair $faq): JsonResponse
    {
        $validated = $request->validate([
            'question' => 'sometimes|string|max:1000',
            'answer_md' => 'sometimes|string|max:5000',
            'language' => 'sometimes|string|max:10',
            'tags' => 'sometimes|array',
        ]);

        $faq->update($validated);
        return response()->json($faq);
    }

    public function deleteFaq(FaqPair $faq): JsonResponse
    {
        $faq->delete();
        return response()->json(['status' => 'success']);
    }
}
