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
        
        if ($selectedSite && $user->id === $selectedSite->owner_user_id) {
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
        $user = $request->user();
        
        // Check ownership
        if ($user->id !== $site->owner_user_id) {
            abort(403, 'Unauthorized');
        }

        // Update individual settings
        foreach ($validated['settings'] as $key => $value) {
            Setting::updateOrCreate(
                ['site_id' => $site->id, 'key' => $key],
                ['value_json' => $value]
            );
        }

        // Also update settings_json on the site for widget config
        $settings = $site->settings()->get()->pluck('value_json', 'key')->toArray();
        $site->settings_json = array_merge($site->settings_json ?? [], $settings);
        $site->save();

        // Also update site settings_json for widget color changes
        if (isset($validated['settings']['widget_primary_color'])) {
            $siteSettings = $site->settings_json ?? [];
            $siteSettings['widget_primary_color'] = $validated['settings']['widget_primary_color'];
            $site->update(['settings_json' => $siteSettings]);
        }

        return back()->with('success', 'Settings updated successfully!');
    }
}