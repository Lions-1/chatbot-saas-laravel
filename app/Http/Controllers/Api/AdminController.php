<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\Setting;
use App\Models\DsarRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminController extends Controller
{
    /**
     * Get user's sites
     * GET /api/admin/sites
     */
    public function sites(Request $request): JsonResponse
    {
        $sites = $request->user()->sites()->with('settings')->get();
        return response()->json($sites);
    }

    /**
     * Create new site
     * POST /api/admin/sites
     */
    public function createSite(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => 'required|string|max:255|unique:sites,domain',
            'settings' => 'sometimes|array',
        ]);

        $site = Site::create([
            'owner_user_id' => $request->user()->id,
            'domain' => $validated['domain'],
            'settings_json' => $validated['settings'] ?? [],
        ]);

        return response()->json($site, 201);
    }

    /**
     * Update site
     * PUT /api/admin/sites/{site}
     */
    public function updateSite(Request $request, Site $site): JsonResponse
    {
        $this->authorize('update', $site);

        $validated = $request->validate([
            'domain' => 'sometimes|string|max:255|unique:sites,domain,'.$site->id,
            'settings' => 'sometimes|array',
        ]);

        $site->update(array_filter([
            'domain' => $validated['domain'] ?? null,
            'settings_json' => $validated['settings'] ?? null,
        ]));

        return response()->json($site);
    }

    /**
     * Delete site
     * DELETE /api/admin/sites/{site}
     */
    public function deleteSite(Site $site): JsonResponse
    {
        $this->authorize('delete', $site);
        $site->delete();
        return response()->json(['status' => 'success']);
    }

    /**
     * Get site settings
     * GET /api/admin/settings
     */
    public function getSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
        ]);

        $settings = Setting::where('site_id', $validated['site_id'])->get();
        return response()->json($settings);
    }

    /**
     * Update site settings
     * POST /api/admin/settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'settings' => 'required|array',
        ]);

        foreach ($validated['settings'] as $key => $value) {
            Setting::updateOrCreate(
                ['site_id' => $validated['site_id'], 'key' => $key],
                ['value_json' => $value]
            );
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Create DSAR request
     * POST /api/dsar/request
     */
    public function dsarRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => 'required|string|max:255',
            'session_id' => 'required|string|max:255',
        ]);

        $site = Site::where('domain', $validated['domain'])->firstOrFail();
        $sessionHash = hash('sha256', $validated['session_id']);
        $exportToken = bin2hex(random_bytes(32));

        $dsarRequest = DsarRequest::create([
            'site_id' => $site->id,
            'session_id_hash' => $sessionHash,
            'export_token' => $exportToken,
            'status' => 'pending',
            'expires_at' => now()->addDays(30),
        ]);

        return response()->json([
            'status' => 'success',
            'export_token' => $exportToken,
            'expires_at' => $dsarRequest->expires_at,
        ]);
    }

    /**
     * Export DSAR data
     * GET /api/dsar/export/{token}
     */
    public function dsarExport(string $token): JsonResponse
    {
        $dsarRequest = DsarRequest::where('export_token', $token)
                                 ->where('expires_at', '>', now())
                                 ->firstOrFail();

        // Get user data for the session
        $site = $dsarRequest->site;
        $conversations = $site->conversations()
                             ->where('session_id_hash', $dsarRequest->session_id_hash)
                             ->with('messages')
                             ->get();

        $exportData = [
            'site' => $site->domain,
            'session_id_hash' => $dsarRequest->session_id_hash,
            'conversations' => $conversations,
            'exported_at' => now(),
        ];

        $dsarRequest->update(['status' => 'completed']);

        return response()->json($exportData);
    }
}
