<?php

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\KnowledgeBaseController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\WidgetController;
use Illuminate\Support\Facades\Route;

// Public Widget API Routes (rate limited for public access)
Route::middleware(['throttle:chat'])->group(function () {
    Route::post('/chat', [ChatController::class, 'chat']);
    Route::get('/chat/stream', [ChatController::class, 'stream']);
    Route::post('/feedback', [ChatController::class, 'feedback']);
    Route::post('/consent', [ChatController::class, 'consent']);
    
    // Widget configuration
    Route::get('/widget/config', [WidgetController::class, 'config']);
    Route::get('/widget/loader.js', [WidgetController::class, 'loader']);
});

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toISOString(),
        'version' => '1.0.0'
    ]);
});

// Admin API Routes (authentication required)
Route::middleware(['auth:sanctum', 'throttle:admin'])->prefix('admin')->group(function () {
    // Site management
    Route::get('/sites', [AdminController::class, 'sites']);
    Route::post('/sites', [AdminController::class, 'createSite']);
    Route::put('/sites/{site}', [AdminController::class, 'updateSite']);
    Route::delete('/sites/{site}', [AdminController::class, 'deleteSite']);
    
    // Knowledge base management
    Route::prefix('kb')->group(function () {
        Route::get('/documents', [KnowledgeBaseController::class, 'documents']);
        Route::post('/discover', [KnowledgeBaseController::class, 'discover']);
        Route::post('/crawl', [KnowledgeBaseController::class, 'crawl']);
        Route::post('/upload', [KnowledgeBaseController::class, 'upload']);
        Route::delete('/documents/{document}', [KnowledgeBaseController::class, 'deleteDocument']);
        
        // FAQ management
        Route::get('/faq', [KnowledgeBaseController::class, 'faqList']);
        Route::post('/faq', [KnowledgeBaseController::class, 'createFaq']);
        Route::put('/faq/{faq}', [KnowledgeBaseController::class, 'updateFaq']);
        Route::delete('/faq/{faq}', [KnowledgeBaseController::class, 'deleteFaq']);
    });
    
    // Analytics
    Route::prefix('analytics')->group(function () {
        Route::get('/conversations', [AnalyticsController::class, 'conversations']);
        Route::get('/rollups', [AnalyticsController::class, 'rollups']);
        Route::get('/dashboard', [AnalyticsController::class, 'dashboard']);
    });
    
    // Settings
    Route::get('/settings', [AdminController::class, 'getSettings']);
    Route::post('/settings', [AdminController::class, 'updateSettings']);
});

// DSAR (Data Subject Access Request) endpoints
Route::middleware(['throttle:dsar'])->prefix('dsar')->group(function () {
    Route::post('/request', [AdminController::class, 'dsarRequest']);
    Route::get('/export/{token}', [AdminController::class, 'dsarExport']);
});