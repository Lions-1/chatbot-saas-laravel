<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SiteController;
use App\Http\Controllers\Admin\KnowledgeBaseController;
use App\Http\Controllers\Admin\ConversationController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    
    // Sites Management
    Route::resource('sites', SiteController::class);
    
    // Knowledge Base Management
    Route::prefix('knowledge-base')->name('knowledge-base.')->group(function () {
        Route::get('/', [KnowledgeBaseController::class, 'index'])->name('index');
        Route::get('/documents', [KnowledgeBaseController::class, 'documents'])->name('documents');
        Route::post('/upload', [KnowledgeBaseController::class, 'upload'])->name('upload');
        Route::post('/crawl', [KnowledgeBaseController::class, 'crawl'])->name('crawl');
        Route::post('/discover', [KnowledgeBaseController::class, 'discover'])->name('discover');
        Route::delete('/documents/{document}', [KnowledgeBaseController::class, 'deleteDocument'])->name('documents.delete');
        
        // FAQ Management
        Route::get('/faq', [KnowledgeBaseController::class, 'faq'])->name('faq');
        Route::post('/faq', [KnowledgeBaseController::class, 'createFaq'])->name('faq.create');
        Route::put('/faq/{faq}', [KnowledgeBaseController::class, 'updateFaq'])->name('faq.update');
        Route::delete('/faq/{faq}', [KnowledgeBaseController::class, 'deleteFaq'])->name('faq.delete');
    });
    
    // Conversations
    Route::resource('conversations', ConversationController::class)->only(['index', 'show']);
    
    // Analytics
    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/', [AnalyticsController::class, 'index'])->name('index');
        Route::get('/export', [AnalyticsController::class, 'export'])->name('export');
    });
    
    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::post('/update', [SettingsController::class, 'update'])->name('update');
    });
});