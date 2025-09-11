@extends('layouts.admin')

@section('title', 'Edit Site')

@section('content')
<div class="max-w-2xl">
    <div class="md:flex md:items-center md:justify-between mb-6">
        <div class="min-w-0 flex-1">
            <h2 class="text-2xl font-bold leading-7 text-gray-900 dark:text-gray-100 sm:truncate sm:text-3xl sm:tracking-tight">
                Edit Site
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Update your chatbot site configuration.
            </p>
        </div>
        <div class="mt-4 flex md:ml-4 md:mt-0">
            <a href="{{ route('admin.sites.show', $site) }}" 
               class="inline-flex items-center rounded-md bg-white dark:bg-gray-800 px-3 py-2 text-sm font-semibold text-gray-900 dark:text-gray-100 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
                Cancel
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.sites.update', $site) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <div class="space-y-6">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Site Name
                        </label>
                        <div class="mt-2">
                            <input type="text" name="name" id="name" value="{{ old('name', $site->settings_json['name'] ?? '') }}" required
                                   class="block w-full rounded-md border-0 py-1.5 text-gray-900 dark:text-gray-100 dark:bg-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-600 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                        </div>
                        @error('name')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="domain" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Domain
                        </label>
                        <div class="mt-2">
                            <input type="text" name="domain" id="domain" value="{{ old('domain', $site->domain) }}" required
                                   class="block w-full rounded-md border-0 py-1.5 text-gray-900 dark:text-gray-100 dark:bg-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-600 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                        </div>
                        @error('domain')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Description
                        </label>
                        <div class="mt-2">
                            <textarea name="description" id="description" rows="3"
                                      class="block w-full rounded-md border-0 py-1.5 text-gray-900 dark:text-gray-100 dark:bg-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-600 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">{{ old('description', $site->settings_json['description'] ?? '') }}</textarea>
                        </div>
                        @error('description')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="theme" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Theme
                        </label>
                        <div class="mt-2">
                            <select name="theme" id="theme" required
                                    class="block w-full rounded-md border-0 py-1.5 text-gray-900 dark:text-gray-100 dark:bg-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-600 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                <option value="default" {{ old('theme', $site->settings_json['theme'] ?? 'default') === 'default' ? 'selected' : '' }}>Default</option>
                                <option value="minimal" {{ old('theme', $site->settings_json['theme'] ?? 'default') === 'minimal' ? 'selected' : '' }}>Minimal</option>
                                <option value="modern" {{ old('theme', $site->settings_json['theme'] ?? 'default') === 'modern' ? 'selected' : '' }}>Modern</option>
                            </select>
                        </div>
                        @error('theme')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="language" class="block text-sm font-medium text-gray-900 dark:text-gray-100">
                            Language
                        </label>
                        <div class="mt-2">
                            <select name="language" id="language" required
                                    class="block w-full rounded-md border-0 py-1.5 text-gray-900 dark:text-gray-100 dark:bg-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-600 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                <option value="en" {{ old('language', $site->settings_json['language'] ?? 'en') === 'en' ? 'selected' : '' }}>English</option>
                                <option value="es" {{ old('language', $site->settings_json['language'] ?? 'en') === 'es' ? 'selected' : '' }}>Spanish</option>
                                <option value="fr" {{ old('language', $site->settings_json['language'] ?? 'en') === 'fr' ? 'selected' : '' }}>French</option>
                            </select>
                        </div>
                        @error('language')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit"
                    class="inline-flex justify-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                Update Site
            </button>
        </div>
    </form>
</div>
@endsection