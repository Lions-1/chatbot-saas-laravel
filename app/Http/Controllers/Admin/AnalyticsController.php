<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\Conversation;
use App\Models\AnalyticsDaily;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class AnalyticsController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $user = $request->user();
        $sites = $user->sites()->get();
        $selectedSiteId = $request->get('site_id', $sites->first()?->id);
        $selectedSite = $selectedSiteId ? Site::find($selectedSiteId) : null;

        $analytics = [];
        
        if ($selectedSite) {
            $this->authorize('view', $selectedSite);
            
            // Daily rollups for the last 30 days
            $dailyRollups = $selectedSite->analyticsDaily()
                ->where('date', '>=', now()->subDays(30))
                ->orderBy('date')
                ->get();
            
            // Recent conversations with details
            $recentConversations = $selectedSite->conversations()
                ->with('messages')
                ->latest()
                ->limit(10)
                ->get();
            
            $analytics = [
                'daily_rollups' => $dailyRollups,
                'recent_conversations' => $recentConversations,
                'total_conversations' => $selectedSite->conversations()->count(),
                'avg_messages_per_conversation' => $selectedSite->conversations()
                    ->withCount('messages')
                    ->get()
                    ->avg('messages_count'),
            ];
        }

        return view('admin.analytics.index', compact('sites', 'selectedSite', 'analytics'));
    }

    public function export(Request $request)
    {
        $user = $request->user();
        $siteId = $request->get('site_id');
        $site = Site::findOrFail($siteId);
        
        $this->authorize('view', $site);
        
        $conversations = $site->conversations()
            ->with('messages')
            ->get();
        
        return response()->json([
            'site' => $site->domain,
            'conversations' => $conversations,
            'exported_at' => now(),
        ]);
    }
}