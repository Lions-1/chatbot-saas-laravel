<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class SiteController extends Controller
{
    use AuthorizesRequests;
    public function index(Request $request)
    {
        $sites = $request->user()->sites()
            ->withCount(['conversations', 'kbDocuments'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        
        return view('admin.sites.index', compact('sites'));
    }
    
    public function create()
    {
        return view('admin.sites.create');
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)*$/',
                'unique:sites,domain'
            ],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);
        
        $site = Site::create([
            'owner_user_id' => $request->user()->id,
            'domain' => $validated['domain'],
            'settings_json' => [
                'name' => $validated['name'],
                'description' => $validated['description'] ?? '',
                'theme' => 'default',
                'language' => 'en',
            ]
        ]);
        
        return redirect()->route('admin.sites.show', $site)
            ->with('success', 'Site created successfully!');
    }
    
    public function show(Site $site)
    {
        // Check ownership instead of using policy
        if (auth()->user()->id !== $site->owner_user_id) {
            abort(403, 'Unauthorized');
        }
        
        $site->load(['kbDocuments' => function($query) {
            $query->latest()->limit(5);
        }]);
        
        // Get recent conversations
        $recentConversations = $site->conversations()
            ->with('messages')
            ->latest()
            ->limit(5)
            ->get();
        
        // Get site statistics safely
        $stats = [
            'total_documents' => $site->kbDocuments()->count(),
            'processed_documents' => $site->kbDocuments()->where('status', 'processed')->count(),
            'total_conversations' => $site->conversations()->count(),
            'total_chunks' => 0, // Simplified for now to avoid errors
        ];
        
        return view('admin.sites.show', compact('site', 'recentConversations', 'stats'));
    }
    
    public function edit(Site $site)
    {
        if (auth()->user()->id !== $site->owner_user_id) {
            abort(403, 'Unauthorized');
        }
        return view('admin.sites.edit', compact('site'));
    }
    
    public function update(Request $request, Site $site)
    {
        if (auth()->user()->id !== $site->owner_user_id) {
            abort(403, 'Unauthorized');
        }
        
        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)*$/',
                Rule::unique('sites', 'domain')->ignore($site->id)
            ],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'theme' => 'required|string|in:default,minimal,modern',
            'language' => 'required|string|in:en,es,fr',
        ]);
        
        $settings = $site->settings_json ?? [];
        $settings['name'] = $validated['name'];
        $settings['description'] = $validated['description'] ?? '';
        $settings['theme'] = $validated['theme'];
        $settings['language'] = $validated['language'];
        
        $site->update([
            'domain' => $validated['domain'],
            'settings_json' => $settings,
        ]);
        
        return redirect()->route('admin.sites.show', $site)
            ->with('success', 'Site updated successfully!');
    }
    
    public function destroy(Site $site)
    {
        if (auth()->user()->id !== $site->owner_user_id) {
            abort(403, 'Unauthorized');
        }
        
        $site->delete();
        
        return redirect()->route('admin.sites.index')
            ->with('success', 'Site deleted successfully!');
    }
}