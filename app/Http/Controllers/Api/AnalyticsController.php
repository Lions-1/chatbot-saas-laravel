<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\AnalyticsDaily;
use App\Models\AnalyticsEvent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    /**
     * Get conversations for analytics
     * GET /api/admin/analytics/conversations
     */
    public function conversations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'from' => 'sometimes|date',
            'to' => 'sometimes|date',
            'status' => 'sometimes|string',
        ]);

        $query = Conversation::where('site_id', $validated['site_id'])
                            ->with(['messages' => function($q) {
                                $q->latest();
                            }]);

        if (isset($validated['from'])) {
            $query->where('created_at', '>=', $validated['from']);
        }

        if (isset($validated['to'])) {
            $query->where('created_at', '<=', $validated['to']);
        }

        $conversations = $query->paginate(50);

        return response()->json($conversations);
    }

    /**
     * Get analytics rollups
     * GET /api/admin/analytics/rollups
     */
    public function rollups(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'from' => 'sometimes|date',
            'to' => 'sometimes|date',
        ]);

        $query = AnalyticsDaily::where('site_id', $validated['site_id']);

        if (isset($validated['from'])) {
            $query->where('date', '>=', $validated['from']);
        }

        if (isset($validated['to'])) {
            $query->where('date', '<=', $validated['to']);
        }

        $rollups = $query->orderBy('date', 'desc')->get();

        return response()->json($rollups);
    }

    /**
     * Get dashboard analytics
     * GET /api/admin/analytics/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
        ]);

        $siteId = $validated['site_id'];

        // Basic metrics
        $totalConversations = Conversation::where('site_id', $siteId)->count();
        $totalMessages = Conversation::where('site_id', $siteId)
                                   ->withCount('messages')
                                   ->get()
                                   ->sum('messages_count');

        // Recent activity (last 30 days)
        $recentConversations = Conversation::where('site_id', $siteId)
                                         ->where('created_at', '>=', now()->subDays(30))
                                         ->count();

        // Average messages per conversation
        $avgMessagesPerConversation = $totalConversations > 0 
                                    ? round($totalMessages / $totalConversations, 2) 
                                    : 0;

        // Most recent rollups
        $recentRollups = AnalyticsDaily::where('site_id', $siteId)
                                      ->orderBy('date', 'desc')
                                      ->limit(7)
                                      ->get();

        return response()->json([
            'total_conversations' => $totalConversations,
            'total_messages' => $totalMessages,
            'recent_conversations' => $recentConversations,
            'avg_messages_per_conversation' => $avgMessagesPerConversation,
            'recent_rollups' => $recentRollups,
            'updated_at' => now(),
        ]);
    }
}
