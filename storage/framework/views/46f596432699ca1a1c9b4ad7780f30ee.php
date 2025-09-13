<?php $__env->startSection('title', 'Conversations'); ?>

<?php $__env->startSection('content'); ?>
<div x-data="conversations()" x-init="init()">
    <!-- Site Selector -->
    <?php if($sites->count() > 1): ?>
    <div class="mb-6">
        <label for="site-select" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
            Select Site
        </label>
        <select id="site-select" 
                @change="changeSite($event.target.value)"
                class="block w-full max-w-sm rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
            <?php $__currentLoopData = $sites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $site): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($site->id); ?>" <?php echo e($selectedSite && $selectedSite->id === $site->id ? 'selected' : ''); ?>>
                    <?php echo e($site->settings_json['name'] ?? $site->domain); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <?php endif; ?>

    <?php if($selectedSite): ?>
        <div class="sm:flex sm:items-center mb-6">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Conversations</h1>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                    Chat history and user interactions for <?php echo e($selectedSite->settings_json['name'] ?? $selectedSite->domain); ?>.
                </p>
            </div>
        </div>

        <?php if($conversations->count() > 0): ?>
            <div class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-md">
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php $__currentLoopData = $conversations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $conversation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <a href="<?php echo e(route('admin.conversations.show', $conversation)); ?>" 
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
                                                Conversation #<?php echo e($conversation->id); ?>

                                            </p>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                <?php echo e($conversation->messages_count); ?> <?php echo e(Str::plural('message', $conversation->messages_count)); ?> • 
                                                Started <?php echo e($conversation->created_at->diffForHumans()); ?>

                                            </p>
                                            <?php if($conversation->messages->first()): ?>
                                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                                    "<?php echo e(Str::limit($conversation->messages->first()->content, 100)); ?>"
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="flex items-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                            <?php echo e($conversation->messages_count); ?> messages
                                        </span>
                                        <svg class="ml-2 h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </div>
                            </a>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                <?php echo e($conversations->appends(request()->query())->links()); ?>

            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No conversations</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Users haven't started any conversations with this chatbot yet.</p>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9-9a9 9 0 00-9 9m9 9c0-5 0-9-9-9s-9 4-9 9"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No sites</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Create a site first to view conversations.</p>
        </div>
    <?php endif; ?>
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
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\notetaker\resources\views/admin/conversations/index.blade.php ENDPATH**/ ?>