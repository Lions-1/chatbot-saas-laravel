@extends('layouts.admin')

@section('title', 'Conversation #' . $conversation->id)

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">
                    Conversation #{{ $conversation->id }}
                </h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $conversation->messages->count() }} {{ Str::plural('message', $conversation->messages->count()) }} • 
                    Started {{ $conversation->created_at->format('M j, Y g:i A') }}
                </p>
            </div>
            <a href="{{ route('admin.conversations.index', ['site_id' => $conversation->site_id]) }}" 
               class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700">
                <svg class="-ml-0.5 mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Conversations
            </a>
        </div>
    </div>

    <!-- Conversation Messages -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <div class="space-y-6">
                @foreach($conversation->messages as $message)
                    <div class="flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                        <div class="flex max-w-xs lg:max-w-md {{ $message->role === 'user' ? 'flex-row-reverse' : 'flex-row' }}">
                            <!-- Avatar -->
                            <div class="flex-shrink-0 {{ $message->role === 'user' ? 'ml-3' : 'mr-3' }}">
                                @if($message->role === 'user')
                                    <div class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center">
                                        <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                    </div>
                                @else
                                    <div class="h-8 w-8 rounded-full bg-indigo-500 flex items-center justify-center">
                                        <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                @endif
                            </div>

                            <!-- Message Content -->
                            <div class="flex-1">
                                <div class="relative px-4 py-2 text-sm rounded-lg shadow {{ $message->role === 'user' ? 'bg-blue-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100' }}">
                                    <div class="font-medium mb-1">
                                        {{ $message->role === 'user' ? 'User' : 'Assistant' }}
                                    </div>
                                    <div class="whitespace-pre-wrap">{{ $message->content }}</div>
                                    
                                    <!-- Provider/Confidence Info for Assistant Messages -->
                                    @if($message->role === 'assistant')
                                        <div class="mt-2 pt-2 border-t border-gray-200 dark:border-gray-600 text-xs opacity-75">
                                            <div class="flex items-center justify-between">
                                                <span>Provider: {{ $message->provider ?? 'unknown' }}</span>
                                                @if($message->confidence)
                                                    <span>Confidence: {{ number_format($message->confidence * 100, 1) }}%</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                    
                                    <!-- Citations -->
                                    @if($message->citations_json && count($message->citations_json) > 0)
                                        <div class="mt-2 pt-2 border-t border-gray-200 dark:border-gray-600">
                                            <p class="text-xs font-medium mb-1">Sources:</p>
                                            <ul class="text-xs space-y-1">
                                                @foreach($message->citations_json as $citation)
                                                    <li class="truncate">• {{ $citation['source'] ?? 'Unknown source' }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </div>
                                
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400 {{ $message->role === 'user' ? 'text-right' : 'text-left' }}">
                                    {{ $message->created_at->format('g:i A') }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Conversation Metadata -->
    <div class="mt-6 bg-white dark:bg-gray-800 shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Conversation Details</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Site</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $conversation->site->domain }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Started</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $conversation->created_at->format('M j, Y g:i A') }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Last Activity</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $conversation->updated_at->format('M j, Y g:i A') }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Message Count</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $conversation->messages->count() }}</dd>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection