<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\Chat\ChatService;
use App\Services\Security\SecurityService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ChatController extends Controller
{
    public function __construct(
        private ChatService $chatService,
        private SecurityService $securityService
    ) {}

    /**
     * Process a chat message
     * POST /api/chat
     */
    public function chat(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'message' => 'required|string|max:2000',
                'session_id' => 'required|string|max:255',
                'site_id' => 'required|string',
                'locale' => 'sometimes|string|max:10',
            ]);

            // Security validation
            if (!$this->securityService->validateRequest($request)) {
                return response()->json(['error' => 'Request blocked by security policy'], 429);
            }

            // Find site
            $site = Site::where('domain', $validated['site_id'])
                       ->orWhere('id', $validated['site_id'])
                       ->firstOrFail();

            // Process message
            $response = $this->chatService->processMessage(
                $site,
                $validated['session_id'],
                $validated['message'],
                $validated['locale'] ?? 'en'
            );

            return response()->json([
                'answer_md' => $response['content'],
                'citations' => $response['citations'] ?? [],
                'confidence' => $response['confidence'] ?? 0.0,
                'provider_used' => $response['provider'] ?? 'kb-only',
            ]);

        } catch (ValidationException $e) {
            return response()->json(['error' => 'Invalid input', 'details' => $e->errors()], 400);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Submit feedback on a chat response
     * POST /api/feedback
     */
    public function feedback(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => 'required|string',
            'message_id' => 'sometimes|integer',
            'rating' => 'required|in:up,down',
            'comment' => 'sometimes|string|max:500',
        ]);

        // Log feedback for analytics
        // TODO: Implement feedback storage and analytics

        return response()->json(['status' => 'success']);
    }

    /**
     * Update consent flag for conversation
     * POST /api/consent
     */
    public function consent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => 'required|string',
            'site_id' => 'required|string',
            'consent' => 'required|boolean',
        ]);

        // Find site and conversation
        $site = Site::where('domain', $validated['site_id'])
                   ->orWhere('id', $validated['site_id'])
                   ->firstOrFail();

        $sessionHash = hash('sha256', $validated['session_id']);
        
        $conversation = $site->conversations()
                           ->where('session_id_hash', $sessionHash)
                           ->first();

        if ($conversation) {
            $conversation->update(['consent_flag' => $validated['consent']]);
        }

        return response()->json(['status' => 'success']);
    }
}
