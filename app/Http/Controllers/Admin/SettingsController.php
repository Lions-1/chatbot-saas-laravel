<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class SettingsController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $user = $request->user();
        $sites = $user->sites()->get();
        $selectedSiteId = $request->get('site_id', $sites->first()?->id);
        $selectedSite = $selectedSiteId ? Site::find($selectedSiteId) : null;

        $settings = collect();
        
        if ($selectedSite) {
            $this->authorize('view', $selectedSite);
            $settings = $selectedSite->settings()->get()->keyBy('key');
        }

        return view('admin.settings.index', compact('sites', 'selectedSite', 'settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'settings' => 'required|array',
        ]);

        $site = Site::findOrFail($validated['site_id']);
        $this->authorize('update', $site);

        foreach ($validated['settings'] as $key => $value) {
            Setting::updateOrCreate(
                ['site_id' => $site->id, 'key' => $key],
                ['value_json' => $value]
            );
        }

        return back()->with('success', 'Settings updated successfully!');
    }
}