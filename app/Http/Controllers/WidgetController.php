<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;
use App\Helpers\WidgetAssetHelper;

class WidgetController extends Controller
{
    /**
     * Serve the widget embed script for a specific site
     * GET /widget/{site_id}/script.js
     */
    public function script(Request $request, string $siteId)
    {
        try {
            $site = $this->findSite($siteId);
            
            // Get site configuration
            $config = $this->buildWidgetConfig($site, $request);
            
            // Generate the embed script
            $script = $this->generateEmbedScript($config);
            
            return response($script)
                ->header('Content-Type', 'application/javascript')
                ->header('Cache-Control', 'public, max-age=3600')
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET')
                ->header('Access-Control-Allow-Headers', 'Content-Type');
                
        } catch (\Exception $e) {
            // Return a fallback script that shows an error
            $errorScript = $this->generateErrorScript($e->getMessage());
            
            return response($errorScript)
                ->header('Content-Type', 'application/javascript')
                ->header('Cache-Control', 'no-cache');
        }
    }

    /**
     * Serve the iframe content for the widget
     * GET /widget/{site_id}/iframe
     */
    public function iframe(Request $request, string $siteId)
    {
        try {
            $site = $this->findSite($siteId);
            
            // Get configuration from query params or use defaults
            $config = $this->getIframeConfig($request, $site);
            
            // Generate secure nonce for inline scripts
            $nonce = base64_encode(random_bytes(16));
            
            return response(view('widget.iframe', [
                    'config' => $config,
                    'site' => $site,
                    'apiEndpoint' => url("/api/chat"),
                    'nonce' => $nonce
                ]), 200, [
                    'X-Frame-Options' => 'ALLOWALL',
                    'Content-Security-Policy' => "frame-ancestors *; script-src 'self' 'nonce-{$nonce}'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self' https:; object-src 'none'; base-uri 'self';",
                    'X-Content-Type-Options' => 'nosniff',
                    'X-XSS-Protection' => '1; mode=block',
                    'Referrer-Policy' => 'strict-origin-when-cross-origin',
                    'Cache-Control' => 'no-cache, no-store, must-revalidate'
                ]);
                
        } catch (\Exception $e) {
            return response(view('widget.error', ['error' => $e->getMessage()]), 200, [
                    'X-Frame-Options' => 'ALLOWALL'
                ]);
        }
    }

    /**
     * Get widget configuration for a site
     * GET /widget/{site_id}/config
     */
    public function config(Request $request, string $siteId)
    {
        try {
            $site = $this->findSite($siteId);
            $config = $this->buildWidgetConfig($site, $request);
            
            return response()->json($config, 200, [
                'Access-Control-Allow-Origin' => '*',
                'Cache-Control' => 'public, max-age=1800'
            ]);
                
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 404);
        }
    }

    /**
     * Generate the embed code for site owners
     * GET /widget/{site_id}/embed-code
     */
    public function embedCode(Request $request, string $siteId)
    {
        try {
            $site = $this->findSite($siteId);
            
            $embedCode = $this->generateEmbedCode($site, $request);
            
            return response()->json([
                'embed_code' => $embedCode,
                'instructions' => $this->getEmbedInstructions()
            ]);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 404);
        }
    }

    private function findSite(string $siteId): Site
    {
        // Try to find by ID first, then by domain
        $site = Site::query()->where('id', $siteId)
                   ->orWhere('domain', $siteId)
                   ->first();
                   
        if (!$site) {
            throw new \Exception("Site not found: {$siteId}");
        }
        
        return $site;
    }

    private function buildWidgetConfig(Site $site, Request $request): array
    {
        $settings = $site->settings_json ?? [];
        
        return [
            'siteId' => $site->domain ?: $site->id,
            'apiEndpoint' => url('/api/chat'),
            'theme' => $this->getThemeConfig($settings),
            'position' => $this->getPositionConfig($settings),
            'features' => $this->getFeaturesConfig($settings),
            'privacy' => $this->getPrivacyConfig($settings),
            'locale' => $request->get('locale', $settings['locale'] ?? 'en'),
        ];
    }

    private function getIframeConfig(Request $request, Site $site): array
    {
        // Try to decode config from query parameter
        $configParam = $request->get('config');
        if ($configParam) {
            try {
                $decodedConfig = json_decode(base64_decode($configParam), true);
                if ($decodedConfig) {
                    return $decodedConfig;
                }
            } catch (\Exception $e) {
                // Fall back to default config
            }
        }
        
        return $this->buildWidgetConfig($site, $request);
    }

    private function getThemeConfig(array $settings): array
    {
        return [
            'primaryColor' => $settings['theme']['primary_color'] ?? '#007bff',
            'secondaryColor' => $settings['theme']['secondary_color'] ?? '#6c757d',
            'textColor' => $settings['theme']['text_color'] ?? '#333333',
            'backgroundColor' => $settings['theme']['background_color'] ?? '#ffffff',
            'borderRadius' => $settings['theme']['border_radius'] ?? '8px',
            'fontFamily' => $settings['theme']['font_family'] ?? null,
            'customCSS' => $settings['theme']['custom_css'] ?? null,
        ];
    }

    private function getPositionConfig(array $settings): array
    {
        return [
            'placement' => $settings['position']['placement'] ?? 'bottom-right',
            'offsetX' => $settings['position']['offset_x'] ?? 20,
            'offsetY' => $settings['position']['offset_y'] ?? 20,
            'zIndex' => $settings['position']['z_index'] ?? 999999,
        ];
    }

    private function getFeaturesConfig(array $settings): array
    {
        return [
            'enableTypingIndicator' => $settings['features']['typing_indicator'] ?? true,
            'enableMessageHistory' => $settings['features']['message_history'] ?? true,
            'enableFileUpload' => $settings['features']['file_upload'] ?? false,
            'enableFeedback' => $settings['features']['feedback'] ?? true,
            'maxMessageLength' => $settings['features']['max_message_length'] ?? 2000,
            'placeholder' => $settings['features']['placeholder'] ?? 'Type your message...',
            'welcomeMessage' => $settings['features']['welcome_message'] ?? 'Hello! How can I help you today?',
        ];
    }

    private function getPrivacyConfig(array $settings): array
    {
        return [
            'enableGDPRConsent' => $settings['privacy']['gdpr_consent'] ?? false,
            'consentMessage' => $settings['privacy']['consent_message'] ?? 'We use cookies and collect data to improve your experience. Do you consent to data processing?',
            'privacyPolicyUrl' => $settings['privacy']['privacy_policy_url'] ?? null,
            'dataRetentionDays' => $settings['privacy']['data_retention_days'] ?? 30,
        ];
    }

    private function generateEmbedScript(array $config): string
    {
        $configJson = json_encode($config, JSON_UNESCAPED_SLASHES);
        $baseOrigin = url(''); // Laravel app's origin
        
        try {
            // Use WidgetAssetHelper for proper manifest-resolved asset URL
            $wrapperAssetUrl = WidgetAssetHelper::iframeWrapperAsset();
            
            // Get integrity hash for SRI if available
            $integrity = WidgetAssetHelper::getIntegrity('resources/js/widget/iframe/wrapper.ts');
            $integrityAttr = $integrity ? " integrity=\"{$integrity}\" crossorigin=\"anonymous\"" : '';
            
        } catch (\Exception $e) {
            // Fallback to static route if assets not built
            Log::warning('Widget assets not built, using fallback: ' . $e->getMessage());
            $wrapperAssetUrl = url('/widget/iframe-wrapper.js');
            $integrityAttr = '';
        }
        
        return "
(function() {
    // Prevent multiple widget loads
    if (window.ChatWidgetLoaded) return;
    window.ChatWidgetLoaded = true;
    
    // Extract the script's origin from document.currentScript for cross-origin support
    var scriptSrc = document.currentScript ? document.currentScript.src : '{$wrapperAssetUrl}';
    var scriptOrigin = '{$baseOrigin}';
    try {
        // Try to get origin from current script source if available
        if (scriptSrc) {
            var url = new URL(scriptSrc);
            scriptOrigin = url.protocol + '//' + url.host;
        }
    } catch(e) {
        // Fallback to passed origin
        scriptOrigin = '{$baseOrigin}';
    }
    
    // Store config globally with script origin for cross-origin iframe loading
    window.ChatWidgetConfig = Object.assign({$configJson}, {
        _scriptOrigin: scriptOrigin
    });
    
    // Load widget iframe wrapper with proper error handling
    var script = document.createElement('script');
    script.src = '{$wrapperAssetUrl}';
    script.async = true;{$integrityAttr}
    
    script.onload = function() {
        if (window.IframeWidgetWrapper) {
            try {
                new window.IframeWidgetWrapper(window.ChatWidgetConfig);
            } catch (error) {
                console.error('ChatWidget initialization error:', error);
            }
        } else {
            console.error('ChatWidget: IframeWidgetWrapper not found after script load');
        }
    };
    
    script.onerror = function(error) {
        console.error('ChatWidget: Failed to load iframe wrapper script:', error);
        // Optional: Report loading failure to analytics
        if (window.ChatWidgetConfig && window.ChatWidgetConfig.onError) {
            window.ChatWidgetConfig.onError('script_load_failed', error);
        }
    };
    
    // Add to DOM when ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            document.head.appendChild(script);
        });
    } else {
        document.head.appendChild(script);
    }
})();
        ";
    }

    private function generateErrorScript(string $error): string
    {
        return "
console.error('ChatWidget Error: {$error}');
// Optional: Show user-friendly error
if (typeof console !== 'undefined') {
    console.warn('Chat widget failed to load. Please contact support if this persists.');
}
        ";
    }

    private function generateEmbedCode(Site $site, Request $request): string
    {
        $scriptUrl = url("/widget/{$site->domain}/script.js");
        
        return "<script src=\"{$scriptUrl}\" async></script>";
    }

    private function getEmbedInstructions(): array
    {
        return [
            'Simple embed' => 'Copy and paste the embed code into your website HTML, preferably before the closing </body> tag.',
            'WordPress' => 'Add the embed code to your theme\'s footer.php file or use a plugin that allows custom HTML in the footer.',
            'React/Vue' => 'Use dangerouslySetInnerHTML or v-html to insert the script tag, or load it dynamically with JavaScript.',
            'Shopify' => 'Add the embed code to your theme\'s theme.liquid file before the closing </body> tag.',
            'Squarespace' => 'Go to Settings → Advanced → Code Injection and paste the code in the Footer section.',
        ];
    }
}