<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\KbDocument;
use App\Models\FaqPair;
use App\Services\Crawl\CrawlService;
use App\Services\Crawl\DocumentProcessor;
use App\Services\Crawl\SitemapParser;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class KnowledgeBaseController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CrawlService $crawlService,
        private DocumentProcessor $documentProcessor,
        private SitemapParser $sitemapParser
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $sites = $user->sites()->get();
        $selectedSiteId = $request->get('site_id', $sites->first()?->id);
        $selectedSite = $selectedSiteId ? Site::find($selectedSiteId) : null;

        $documents = collect();
        $faqs = collect();
        
        if ($selectedSite) {
            $this->authorize('view', $selectedSite);
            
            $documents = $selectedSite->kbDocuments()
                ->withCount('chunks')
                ->latest()
                ->paginate(10);
                
            $faqs = $selectedSite->faqPairs()
                ->latest()
                ->limit(5)
                ->get();
        }

        return view('admin.knowledge-base.index', compact('sites', 'selectedSite', 'documents', 'faqs'));
    }

    public function upload(Request $request)
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'files.*' => 'required|file|mimes:pdf,csv,md,txt|max:10240',
        ]);

        $site = Site::findOrFail($validated['site_id']);
        $this->authorize('update', $site);

        $uploadedFiles = [];
        $files = $request->file('files');

        if (!$files || !is_array($files)) {
            return back()->with('error', 'No files provided');
        }

        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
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

        return back()->with('success', 'Files uploaded and processed successfully!');
    }

    public function crawl(Request $request)
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'urls' => 'sometimes|array|min:1',
            'urls.*' => 'required|url|max:500',
            'domain' => 'sometimes|string|max:255',
            'use_sitemap' => 'sometimes|boolean',
        ]);

        $site = Site::findOrFail($validated['site_id']);
        $this->authorize('update', $site);

        $urlsToCrawl = [];

        // If domain provided and use_sitemap is true, discover URLs from sitemap
        if (isset($validated['domain']) && ($validated['use_sitemap'] ?? false)) {
            $sitemapUrls = $this->sitemapParser->discoverSitemaps($validated['domain']);
            $relevantUrls = $this->sitemapParser->filterRelevantUrls($sitemapUrls);
            $urlsToCrawl = array_merge($urlsToCrawl, array_slice($relevantUrls, 0, 50));
        }

        // Add manually specified URLs
        if (isset($validated['urls'])) {
            $urlsToCrawl = array_merge($urlsToCrawl, $validated['urls']);
        }

        if (empty($urlsToCrawl)) {
            return back()->with('error', 'No URLs to crawl. Provide URLs or enable sitemap discovery.');
        }

        $urlsToCrawl = array_unique($urlsToCrawl);
        $this->crawlService->crawlSite($site, $urlsToCrawl);

        return back()->with('success', 'Crawling started for ' . count($urlsToCrawl) . ' URLs.');
    }

    public function discover(Request $request)
    {
        $validated = $request->validate([
            'domain' => 'required|string|max:255',
        ]);

        $recommendations = $this->sitemapParser->getCrawlRecommendations($validated['domain']);

        return response()->json($recommendations);
    }

    public function deleteDocument(KbDocument $document)
    {
        $this->authorize('update', $document->site);
        $document->delete();
        
        return back()->with('success', 'Document deleted successfully!');
    }

    // FAQ Management
    public function faq(Request $request)
    {
        $user = $request->user();
        $sites = $user->sites()->get();
        $selectedSiteId = $request->get('site_id', $sites->first()?->id);
        $selectedSite = $selectedSiteId ? Site::find($selectedSiteId) : null;

        $faqs = collect();
        
        if ($selectedSite) {
            $this->authorize('view', $selectedSite);
            $faqs = $selectedSite->faqPairs()->paginate(15);
        }

        return view('admin.knowledge-base.faq', compact('sites', 'selectedSite', 'faqs'));
    }

    public function createFaq(Request $request)
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'question' => 'required|string|max:1000',
            'answer_md' => 'required|string|max:5000',
            'language' => 'required|string|max:10',
            'tags' => 'sometimes|array',
        ]);

        $site = Site::findOrFail($validated['site_id']);
        $this->authorize('update', $site);

        FaqPair::create($validated);

        return back()->with('success', 'FAQ created successfully!');
    }

    public function updateFaq(Request $request, FaqPair $faq)
    {
        $this->authorize('update', $faq->site);

        $validated = $request->validate([
            'question' => 'sometimes|string|max:1000',
            'answer_md' => 'sometimes|string|max:5000',
            'language' => 'sometimes|string|max:10',
            'tags' => 'sometimes|array',
        ]);

        $faq->update($validated);

        return back()->with('success', 'FAQ updated successfully!');
    }

    public function deleteFaq(FaqPair $faq)
    {
        $this->authorize('update', $faq->site);
        $faq->delete();
        
        return back()->with('success', 'FAQ deleted successfully!');
    }
}