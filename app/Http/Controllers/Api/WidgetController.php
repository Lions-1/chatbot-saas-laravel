<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Site;
use Illuminate\Http\Request;

class WidgetController extends Controller
{
    public function config(Request $request)
    {
        $siteId = $request->get('site_id', 'localhost');
        
        // Find site by domain or ID
        $site = Site::where('domain', $siteId)
            ->orWhere('id', $siteId)
            ->first();
        
        if (!$site) {
            // Return default config if site not found
            return response()->json([
                'primaryColor' => '#667eea',
                'theme' => 'light',
                'position' => 'bottom-right',
                'greeting' => 'Hello! How can I help you today?',
            ]);
        }
        
        // Get settings from database
        $dbSettings = [];
        foreach ($site->settings as $setting) {
            $dbSettings[$setting->key] = $setting->value_json;
        }
        
        // Merge with site settings (with database settings taking precedence)
        $settings = array_merge(
            $site->settings_json ?? [],
            $dbSettings,
            [
                'widget_primary_color' => $site->settings_json['widget_primary_color'] ?? '#667eea',
                'widget_theme' => $site->settings_json['widget_theme'] ?? 'light',
                'widget_position' => $site->settings_json['widget_position'] ?? 'bottom-right',
                'widget_greeting' => $site->settings_json['widget_greeting'] ?? 'Hello! How can I help you today?',
            ]
        );
        
        return response()->json([
            'primaryColor' => $settings['primary_color'] ?? $settings['widget_primary_color'] ?? '#667eea',
            'theme' => $settings['widget_theme'] ?? 'light',
            'position' => $settings['widget_position'] ?? 'bottom-right',
            'greeting' => $settings['welcome_message'] ?? $settings['widget_greeting'] ?? 'Hello! How can I help you today?',
        ]);
    }
    
    public function loader(Request $request)
    {
        $siteId = $request->get('site_id', 'localhost');
        
        // Get site configuration
        $configResponse = $this->config($request);
        $config = $configResponse->getData(true);
        
        // Generate dynamic loader.js with site-specific config
        $loaderJs = file_get_contents(public_path('widget/loader.js'));
        
        // Replace default config with site-specific values
        $loaderJs = str_replace(
            "primaryColor: script.getAttribute('data-notetaker-primary-color') || '#667eea'",
            "primaryColor: script.getAttribute('data-notetaker-primary-color') || '{$config['primaryColor']}'",
            $loaderJs
        );
        
        return response($loaderJs)
            ->header('Content-Type', 'application/javascript')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
