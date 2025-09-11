<?php

namespace App\Helpers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;

class WidgetAssetHelper
{
    private static ?array $manifest = null;
    
    /**
     * Get the widget asset manifest
     */
    public static function getManifest(): array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }
        
        $manifestPath = public_path('widget/build/manifest.json');
        
        if (!File::exists($manifestPath)) {
            throw new \Exception('Widget manifest not found. Run npm run build:widget to build assets.');
        }
        
        // Cache manifest for performance in production
        $cacheKey = 'widget_manifest_' . filemtime($manifestPath);
        
        self::$manifest = Cache::remember($cacheKey, 3600, function () use ($manifestPath) {
            return json_decode(File::get($manifestPath), true);
        });
        
        return self::$manifest;
    }
    
    /**
     * Get asset URL by entry name
     */
    public static function asset(string $entry): string
    {
        $manifest = self::getManifest();
        
        $assetPath = $manifest[$entry] ?? null;
        
        if (!$assetPath || !isset($assetPath['file'])) {
            throw new \Exception("Widget asset '{$entry}' not found in manifest.");
        }
        
        return url('widget/build/' . $assetPath['file']);
    }
    
    /**
     * Get iframe-child asset URL
     */
    public static function iframeChildAsset(): string
    {
        return self::asset('resources/js/widget/iframe/child.ts');
    }
    
    /**
     * Get iframe-wrapper asset URL
     */
    public static function iframeWrapperAsset(): string
    {
        return self::asset('resources/js/widget/iframe/wrapper.ts');
    }
    
    /**
     * Get widget main asset URL
     */
    public static function widgetAsset(): string
    {
        return self::asset('resources/js/widget/index.ts');
    }
    
    /**
     * Get iframe initialization script asset URL
     */
    public static function iframeInitAsset(): string
    {
        return self::asset('resources/js/widget/iframe/iframe-init.js');
    }
    
    /**
     * Get iframe styles asset URL
     */
    public static function iframeStylesAsset(): string
    {
        return self::asset('resources/css/widget-iframe.css');
    }
    
    /**
     * Check if assets are built
     */
    public static function assetsExist(): bool
    {
        try {
            self::getManifest();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Get asset integrity hash if available
     */
    public static function getIntegrity(string $entry): ?string
    {
        try {
            $manifest = self::getManifest();
            $assetData = $manifest[$entry] ?? null;
            
            return $assetData['integrity'] ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }
    
    /**
     * Get all widget CSS files
     */
    public static function getCssFiles(): array
    {
        $manifest = self::getManifest();
        $cssFiles = [];
        
        foreach ($manifest as $entryData) {
            if (isset($entryData['css'])) {
                foreach ($entryData['css'] as $cssFile) {
                    $cssFiles[] = url('widget/build/' . $cssFile);
                }
            }
        }
        
        return $cssFiles;
    }
}