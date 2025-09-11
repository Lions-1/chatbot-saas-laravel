<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class ConversationController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $user = $request->user();
        $sites = $user->sites()->get();
        $selectedSiteId = $request->get('site_id', $sites->first()?->id);
        $selectedSite = $selectedSiteId ? Site::find($selectedSiteId) : null;

        $conversations = collect();
        
        if ($selectedSite) {
            $this->authorize('view', $selectedSite);
            
            $conversations = $selectedSite->conversations()
                ->with(['messages' => function($query) {
                    $query->latest()->limit(5);
                }])
                ->withCount('messages')
                ->latest()
                ->paginate(15);
        }

        return view('admin.conversations.index', compact('sites', 'selectedSite', 'conversations'));
    }

    public function show(Conversation $conversation)
    {
        $this->authorize('view', $conversation->site);
        
        $conversation->load(['messages' => function($query) {
            $query->orderBy('created_at');
        }]);

        return view('admin.conversations.show', compact('conversation'));
    }
}