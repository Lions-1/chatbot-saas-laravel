<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\KbDocument;
use App\Models\FaqPair;
use App\Services\Crawl\CrawlService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class KnowledgeBaseController extends Controller
{
    public function __construct(
        private CrawlService $crawlService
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
            'urls' => 'required|array|min:1',
            'urls.*' => 'required|url|max:500',
        ]);

        $site = Site::findOrFail($validated['site_id']);
        $this->crawlService->crawlSite($site, $validated['urls']);

        return response()->json([
            'status' => 'success',
            'message' => 'Crawling started',
            'urls_count' => count($validated['urls'])
        ]);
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
