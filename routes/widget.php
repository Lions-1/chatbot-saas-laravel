<?php

use App\Http\Controllers\WidgetController;
use Illuminate\Support\Facades\Route;

// Widget embed script serving
Route::get('/{siteId}/script.js', [WidgetController::class, 'script'])
    ->name('widget.script')
    ->where('siteId', '[a-zA-Z0-9._-]+');

// Widget iframe content
Route::get('/{siteId}/iframe', [WidgetController::class, 'iframe'])
    ->name('widget.iframe')
    ->where('siteId', '[a-zA-Z0-9._-]+');

// Widget configuration API
Route::get('/{siteId}/config', [WidgetController::class, 'config'])
    ->name('widget.config')
    ->where('siteId', '[a-zA-Z0-9._-]+');

// Widget embed code generation (for admin interface)
Route::get('/{siteId}/embed-code', [WidgetController::class, 'embedCode'])
    ->name('widget.embed-code')
    ->where('siteId', '[a-zA-Z0-9._-]+')
    ->middleware(['auth:sanctum']);

// Static assets for iframe wrapper
Route::get('/iframe-wrapper.js', function () {
    try {
        $assetUrl = \App\Helpers\WidgetAssetHelper::iframeWrapperAsset();
        
        // Extract filename from URL and get file path
        $filename = basename(parse_url($assetUrl, PHP_URL_PATH));
        $filePath = public_path('widget/build/' . $filename);
        
        if (!file_exists($filePath)) {
            abort(404, 'Widget assets not built. Run npm run build:widget');
        }
        
        $response = response()->file($filePath);
        $response->headers->set('Content-Type', 'application/javascript');
        $response->headers->set('Cache-Control', 'public, max-age=86400');
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        
        return $response;
    } catch (\Exception $e) {
        abort(404, 'Widget assets not found: ' . $e->getMessage());
    }
})->name('widget.iframe-wrapper');

// Additional static asset routes for widget files
Route::get('/widget.js', function () {
    try {
        $assetUrl = \App\Helpers\WidgetAssetHelper::widgetAsset();
        $filename = basename(parse_url($assetUrl, PHP_URL_PATH));
        $filePath = public_path('widget/build/' . $filename);
        
        if (!file_exists($filePath)) {
            abort(404, 'Widget assets not built. Run npm run build:widget');
        }
        
        $response = response()->file($filePath);
        $response->headers->set('Content-Type', 'application/javascript');
        $response->headers->set('Cache-Control', 'public, max-age=86400');
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        
        return $response;
    } catch (\Exception $e) {
        abort(404, 'Widget assets not found: ' . $e->getMessage());
    }
})->name('widget.main-script');

// Serve widget build assets with cache busting
Route::get('/build/{file}', function ($file) {
    $filePath = public_path('widget/build/' . $file);
    
    if (!file_exists($filePath)) {
        abort(404, 'Asset not found');
    }
    
    $extension = pathinfo($file, PATHINFO_EXTENSION);
    $contentType = match($extension) {
        'js' => 'application/javascript',
        'css' => 'text/css',
        'map' => 'application/json',
        default => 'application/octet-stream'
    };
    
    $response = response()->file($filePath);
    $response->headers->set('Content-Type', $contentType);
    $response->headers->set('Cache-Control', 'public, max-age=31536000'); // 1 year for versioned assets
    $response->headers->set('Access-Control-Allow-Origin', '*');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    
    return $response;
})->name('widget.build-asset')->where('file', '.*');