@extends('layouts.admin')

@section('title', 'Conversations')

@section('content')
<div x-data="conversations()" x-init="init()">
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
        <div class="sm:flex sm:items-center mb-6">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Conversations</h1>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                    Chat history and user interactions for {{ $selectedSite->settings_json['name'] ?? $selectedSite->domain }}.
                </p>
            </div>
        </div>

        @if($conversations->count() > 0)
            <div class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-md">
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($conversations as $conversation)
                        <li>
                            <a href="{{ route('admin.conversations.show', $conversation) }}" 
                               class="block hover:bg-gray-50 dark:hover:bg-gray-700 px-4 py-4 sm:px-6">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                            </svg>
                                        </div>
                                        <div class="ml-4 min-w-0 flex-1">
                                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                Conversation #{{ $conversation->id }}
                                            </p>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                {{ $conversation->messages_count }} {{ Str::plural('message', $conversation->messages_count) }} • 
                                                Started {{ $conversation->created_at->diffForHumans() }}
                                            </p>
                                            @if($conversation->messages->first())
                                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                                    "{{ Str::limit($conversation->messages->first()->content, 100) }}"
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                            {{ $conversation->messages_count }} messages
                                        </span>
                                        <svg class="ml-2 h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                {{ $conversations->appends(request()->query())->links() }}
            </div>
        @else
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No conversations</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Users haven't started any conversations with this chatbot yet.</p>
            </div>
        @endif
    @else
        <div class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9-9a9 9 0 00-9 9m9 9c0-5 0-9-9-9s-9 4-9 9"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No sites</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Create a site first to view conversations.</p>
        </div>
    @endif
</div>

<script>
function conversations() {
    return {
        init() {
            // Initialize component
        },
        
        changeSite(siteId) {
            window.location.href = `?site_id=${siteId}`;
        }
    }
}
</script>
@endsection