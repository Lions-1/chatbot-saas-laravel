@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
<div x-data="settings()" x-init="init()">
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
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Settings</h1>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                    Configure chatbot behavior and preferences for {{ $selectedSite->settings_json['name'] ?? $selectedSite->domain }}.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $selectedSite->id }}">
            
            <div class="space-y-6">
                <!-- Chatbot Behavior -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Chatbot Behavior</h3>
                        
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Response Style
                                </label>
                                <select name="settings[response_style]" 
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="helpful" {{ ($settings['response_style']->value_json ?? 'helpful') === 'helpful' ? 'selected' : '' }}>Helpful</option>
                                    <option value="friendly" {{ ($settings['response_style']->value_json ?? 'helpful') === 'friendly' ? 'selected' : '' }}>Friendly</option>
                                    <option value="professional" {{ ($settings['response_style']->value_json ?? 'helpful') === 'professional' ? 'selected' : '' }}>Professional</option>
                                    <option value="concise" {{ ($settings['response_style']->value_json ?? 'helpful') === 'concise' ? 'selected' : '' }}>Concise</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Default Language
                                </label>
                                <select name="settings[default_language]" 
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="en" {{ ($settings['default_language']->value_json ?? 'en') === 'en' ? 'selected' : '' }}>English</option>
                                    <option value="es" {{ ($settings['default_language']->value_json ?? 'en') === 'es' ? 'selected' : '' }}>Spanish</option>
                                    <option value="fr" {{ ($settings['default_language']->value_json ?? 'en') === 'fr' ? 'selected' : '' }}>French</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Welcome Message
                            </label>
                            <textarea name="settings[welcome_message]" rows="3"
                                      class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                      placeholder="Hi! How can I help you today?">{{ $settings['welcome_message']->value_json ?? 'Hi! How can I help you today?' }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Appearance -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Widget Appearance</h3>
                        
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Primary Color
                                </label>
                                <input type="color" name="settings[primary_color]" 
                                       value="{{ $settings['primary_color']->value_json ?? '#4F46E5' }}"
                                       class="block w-16 h-10 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Widget Position
                                </label>
                                <select name="settings[widget_position]" 
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="bottom-right" {{ ($settings['widget_position']->value_json ?? 'bottom-right') === 'bottom-right' ? 'selected' : '' }}>Bottom Right</option>
                                    <option value="bottom-left" {{ ($settings['widget_position']->value_json ?? 'bottom-right') === 'bottom-left' ? 'selected' : '' }}>Bottom Left</option>
                                    <option value="top-right" {{ ($settings['widget_position']->value_json ?? 'bottom-right') === 'top-right' ? 'selected' : '' }}>Top Right</option>
                                    <option value="top-left" {{ ($settings['widget_position']->value_json ?? 'bottom-right') === 'top-left' ? 'selected' : '' }}>Top Left</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="inline-flex items-center">
                                    <input type="checkbox" name="settings[show_branding]" value="1" 
                                           {{ ($settings['show_branding']->value_json ?? true) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Show branding</span>
                                </label>
                            </div>
                            
                            <div>
                                <label class="inline-flex items-center">
                                    <input type="checkbox" name="settings[enable_sound]" value="1" 
                                           {{ ($settings['enable_sound']->value_json ?? false) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Enable notification sounds</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rate Limiting -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Rate Limiting</h3>
                        
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Messages per minute
                                </label>
                                <input type="number" name="settings[rate_limit_per_minute]" 
                                       value="{{ $settings['rate_limit_per_minute']->value_json ?? 10 }}" min="1" max="100"
                                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Messages per day
                                </label>
                                <input type="number" name="settings[rate_limit_per_day]" 
                                       value="{{ $settings['rate_limit_per_day']->value_json ?? 100 }}" min="1" max="10000"
                                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- GDPR & Privacy -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Privacy & GDPR</h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="inline-flex items-center">
                                    <input type="checkbox" name="settings[gdpr_enabled]" value="1" 
                                           {{ ($settings['gdpr_enabled']->value_json ?? true) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Enable GDPR compliance features</span>
                                </label>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Data retention (days)
                                </label>
                                <input type="number" name="settings[data_retention_days]" 
                                       value="{{ $settings['data_retention_days']->value_json ?? 365 }}" min="1" max="3650"
                                       class="block w-full max-w-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Conversations older than this will be automatically deleted</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Save Button -->
                <div class="flex justify-end">
                    <button type="submit"
                            class="inline-flex justify-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        Save Settings
                    </button>
                </div>
            </div>
        </form>
    @else
        <div class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No sites</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Create a site first to configure settings.</p>
        </div>
    @endif
</div>

<script>
function settings() {
    return {
        init() {
            // Initialize settings component
        },
        
        changeSite(siteId) {
            window.location.href = `?site_id=${siteId}`;
        }
    }
}
</script>
@endsection