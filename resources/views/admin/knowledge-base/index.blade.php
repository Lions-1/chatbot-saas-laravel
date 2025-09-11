@extends('layouts.admin')

@section('title', 'Knowledge Base')

@section('content')
<div x-data="knowledgeBase()" x-init="init()">
    <!-- Site Selector -->
    @if($sites->count() > 1)
    <div class="mb-6">
        <label for="site-select" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
            Select Site
        </label>
        <select id="site-select" 
                @change="changeSite($event.target.value)"
                class="block w-full max-w-sm rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            @foreach($sites as $site)
                <option value="{{ $site->id }}" {{ $selectedSite && $selectedSite->id === $site->id ? 'selected' : '' }}>
                    {{ $site->settings_json['name'] ?? $site->domain }}
                </option>
            @endforeach
        </select>
    </div>
    @endif

    @if($selectedSite)
        <!-- Action Tabs -->
        <div class="border-b border-gray-200 dark:border-gray-700 mb-6">
            <nav class="-mb-px flex space-x-8">
                <button @click="activeTab = 'documents'" 
                        :class="activeTab === 'documents' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300'"
                        class="whitespace-nowrap border-b-2 py-2 px-1 text-sm font-medium">
                    Documents
                </button>
                <button @click="activeTab = 'upload'" 
                        :class="activeTab === 'upload' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300'"
                        class="whitespace-nowrap border-b-2 py-2 px-1 text-sm font-medium">
                    Upload
                </button>
                <button @click="activeTab = 'crawl'" 
                        :class="activeTab === 'crawl' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300'"
                        class="whitespace-nowrap border-b-2 py-2 px-1 text-sm font-medium">
                    Web Crawl
                </button>
                <button @click="activeTab = 'faq'" 
                        :class="activeTab === 'faq' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300'"
                        class="whitespace-nowrap border-b-2 py-2 px-1 text-sm font-medium">
                    FAQ
                </button>
            </nav>
        </div>

        <!-- Documents Tab -->
        <div x-show="activeTab === 'documents'" x-transition>
            @if($documents->count() > 0)
                <div class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-md">
                    <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($documents as $document)
                            <li class="px-6 py-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0">
                                                @if($document->source_type === 'upload')
                                                    <svg class="h-6 w-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                @else
                                                    <svg class="h-6 w-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9-9a9 9 0 00-9 9m9 9c0-5 0-9-9-9s-9 4-9 9"/>
                                                    </svg>
                                                @endif
                                            </div>
                                            <div class="ml-4 min-w-0 flex-1">
                                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                                    {{ basename($document->url_or_path) }}
                                                </p>
                                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                                    {{ ucfirst($document->source_type) }} • 
                                                    {{ $document->chunks_count ?? 0 }} chunks • 
                                                    {{ $document->created_at->diffForHumans() }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            {{ $document->status === 'processed' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 
                                               ($document->status === 'failed' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' : 
                                                'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200') }}">
                                            {{ ucfirst($document->status) }}
                                        </span>
                                        <form method="POST" action="{{ route('admin.knowledge-base.documents.delete', $document) }}" 
                                              onsubmit="return confirm('Are you sure you want to delete this document?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-400 hover:text-red-600">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="mt-6">
                    {{ $documents->links() }}
                </div>
            @else
                <div class="text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No documents</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Get started by uploading documents or crawling websites.</p>
                </div>
            @endif
        </div>

        <!-- Upload Tab -->
        <div x-show="activeTab === 'upload'" x-transition>
            <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Upload Documents</h3>
                    <form method="POST" action="{{ route('admin.knowledge-base.upload') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="site_id" value="{{ $selectedSite->id }}">
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Select Files
                            </label>
                            <input type="file" name="files[]" multiple accept=".pdf,.csv,.md,.txt"
                                   class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-indigo-900 dark:file:text-indigo-300">
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Supported formats: PDF, CSV, Markdown, Text files (max 10MB each)
                            </p>
                        </div>
                        
                        <button type="submit" 
                                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            Upload Files
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Web Crawl Tab -->
        <div x-show="activeTab === 'crawl'" x-transition>
            <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Crawl Website</h3>
                    <form method="POST" action="{{ route('admin.knowledge-base.crawl') }}">
                        @csrf
                        <input type="hidden" name="site_id" value="{{ $selectedSite->id }}">
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Website Domain
                                </label>
                                <input type="text" name="domain" placeholder="https://example.com"
                                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <div class="mt-2">
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" name="use_sitemap" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                        <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Auto-discover URLs from sitemap</span>
                                    </label>
                                </div>
                            </div>
                            
                            <div x-data="{ urlsText: '' }">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Additional URLs (one per line)
                                </label>
                                <textarea x-model="urlsText" rows="4" placeholder="https://example.com/page1&#10;https://example.com/page2"
                                          class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                                <template x-for="(url, index) in urlsText.split('\n').filter(u => u.trim())">
                                    <input type="hidden" name="urls[]" :value="url.trim()">
                                </template>
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <button type="submit" 
                                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Start Crawling
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- FAQ Tab -->
        <div x-show="activeTab === 'faq'" x-transition>
            <div class="space-y-6">
                <!-- Add FAQ Form -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Add FAQ</h3>
                        <form method="POST" action="{{ route('admin.knowledge-base.faq.create') }}">
                            @csrf
                            <input type="hidden" name="site_id" value="{{ $selectedSite->id }}">
                            
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Question
                                    </label>
                                    <input type="text" name="question" required
                                           class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>
                                
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Answer (Markdown supported)
                                    </label>
                                    <textarea name="answer_md" rows="4" required
                                              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Language
                                    </label>
                                    <select name="language" required
                                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        <option value="en">English</option>
                                        <option value="es">Spanish</option>
                                        <option value="fr">French</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <button type="submit" 
                                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Add FAQ
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- FAQ List -->
                @if($faqs->count() > 0)
                    <div class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-md">
                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($faqs as $faq)
                                <li class="px-6 py-4">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                {{ $faq->question }}
                                            </p>
                                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                                {{ Str::limit(strip_tags($faq->answer_md), 100) }}
                                            </p>
                                            <p class="mt-1 text-xs text-gray-400">
                                                {{ $faq->language }} • {{ $faq->created_at->diffForHumans() }}
                                            </p>
                                        </div>
                                        <div class="flex space-x-2">
                                            <button @click="editFaq = editFaq === {{ $faq->id }} ? null : {{ $faq->id }}" 
                                                    class="text-indigo-400 hover:text-indigo-600">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                            <form method="POST" action="{{ route('admin.knowledge-base.faq.delete', $faq) }}" 
                                                  onsubmit="return confirm('Are you sure you want to delete this FAQ?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-400 hover:text-red-600">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    
                                    <!-- Inline Edit Form -->
                                    <div x-show="editFaq === {{ $faq->id }}" x-transition class="mt-4">
                                        <form method="POST" action="{{ route('admin.knowledge-base.faq.update', $faq) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="space-y-3">
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Question</label>
                                                    <input type="text" name="question" value="{{ $faq->question }}"
                                                           class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Answer</label>
                                                    <textarea name="answer_md" rows="3"
                                                              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">{{ $faq->answer_md }}</textarea>
                                                </div>
                                                <div class="flex space-x-2">
                                                    <button type="submit" class="px-3 py-1 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">Save</button>
                                                    <button type="button" @click="editFaq = null" class="px-3 py-1 bg-gray-300 text-gray-700 text-sm rounded-md hover:bg-gray-400">Cancel</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9-9a9 9 0 00-9 9m9 9c0-5 0-9-9-9s-9 4-9 9"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No sites</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Create a site first to manage its knowledge base.</p>
            <div class="mt-6">
                <a href="{{ route('admin.sites.create') }}" 
                   class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Create Site
                </a>
            </div>
        </div>
    @endif
</div>

<script>
function knowledgeBase() {
    return {
        activeTab: 'documents',
        editFaq: null,
        
        init() {
            // Initialize tab state
        },
        
        changeSite(siteId) {
            window.location.href = `?site_id=${siteId}`;
        }
    }
}
</script>
@endsection