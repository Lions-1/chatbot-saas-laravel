<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\Conversation;
use App\Models\KbDocument;
use App\Models\AnalyticsDaily;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Get user's sites for dropdown
        $sites = $user->sites()->get();
        
        // Selected site (first site if none selected)
        $selectedSiteId = $request->get('site_id', $sites->first()?->id);
        $selectedSite = $selectedSiteId ? Site::find($selectedSiteId) : null;
        
        $stats = [];
        
        if ($selectedSite) {
            // Basic metrics
            $stats = [
                'total_conversations' => $selectedSite->conversations()->count(),
                'total_messages' => $selectedSite->conversations()
                    ->withCount('messages')
                    ->get()
                    ->sum('messages_count'),
                'total_documents' => $selectedSite->kbDocuments()->count(),
                'processed_documents' => $selectedSite->kbDocuments()
                    ->where('status', 'processed')
                    ->count(),
            ];
            
            // Recent activity (last 7 days)
            $recentActivity = $selectedSite->conversations()
                ->where('created_at', '>=', now()->subDays(7))
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('date')
                ->get();
            
            // Document processing status
            $documentStats = $selectedSite->kbDocuments()
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status')
                ->toArray();
            
            $stats['recent_activity'] = $recentActivity;
            $stats['document_stats'] = $documentStats;
            $stats['processing_rate'] = $stats['total_documents'] > 0 
                ? round(($stats['processed_documents'] / $stats['total_documents']) * 100, 1) 
                : 0;
        }
        
        return view('admin.dashboard', compact('sites', 'selectedSite', 'stats'));
    }
}