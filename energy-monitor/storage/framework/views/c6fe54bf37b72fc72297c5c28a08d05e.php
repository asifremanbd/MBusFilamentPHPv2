<?php $__env->startSection('title', 'Page Not Found'); ?>

<?php $__env->startSection('content'); ?>
<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <div class="mx-auto h-24 w-24 text-blue-500">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 12h6m-6-4h6m2 5.291A7.962 7.962 0 0112 15c-2.34 0-4.29-1.009-5.824-2.562M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
            </div>
            <h2 class="mt-6 text-3xl font-extrabold text-gray-900">
                Page Not Found
            </h2>
            <p class="mt-2 text-sm text-gray-600">
                The page you're looking for doesn't exist or has been moved.
            </p>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
            <div class="text-center">
                <h3 class="text-lg font-medium text-gray-900 mb-4">What happened?</h3>
                <p class="text-sm text-gray-600 mb-6">
                    The URL you entered might be incorrect, or the page may have been removed or relocated.
                </p>
                
                <div class="bg-blue-50 rounded-md p-4">
                    <h4 class="text-sm font-medium text-blue-900 mb-2">What can you do?</h4>
                    <ul class="text-xs text-blue-800 space-y-1 text-left">
                        <li>• Check the URL for typos</li>
                        <li>• Use the navigation menu to find what you need</li>
                        <li>• Go back to the previous page</li>
                        <li>• Visit the dashboard</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="flex flex-col sm:flex-row gap-3">
            <button 
                onclick="window.history.back()" 
                class="flex-1 bg-gray-600 hover:bg-gray-700 text-white font-medium py-2 px-4 rounded-md transition duration-150 ease-in-out"
            >
                Go Back
            </button>
            <a 
                href="<?php echo e(route('dashboard')); ?>" 
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md text-center transition duration-150 ease-in-out"
            >
                Dashboard
            </a>
        </div>
        
        <div class="bg-gray-50 rounded-md p-4">
            <h4 class="text-sm font-medium text-gray-900 mb-2">Quick Links</h4>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <a href="<?php echo e(route('dashboard')); ?>" class="text-blue-600 hover:text-blue-500">Dashboard</a>
                <a href="<?php echo e(route('filament.admin.resources.devices.index')); ?>" class="text-blue-600 hover:text-blue-500">Devices</a>
                <a href="<?php echo e(route('filament.admin.resources.gateways.index')); ?>" class="text-blue-600 hover:text-blue-500">Gateways</a>
                <a href="<?php echo e(route('filament.admin.resources.users.index')); ?>" class="text-blue-600 hover:text-blue-500">Users</a>
            </div>
        </div>
        
        <div class="text-center">
            <p class="text-xs text-gray-500">
                If you believe this is an error, please contact our support team at 
                <a href="mailto:support@your-domain.com" class="text-blue-600 hover:text-blue-500">support@your-domain.com</a>
            </p>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\MBusFilamentPHPv2\energy-monitor\resources\views/errors/404.blade.php ENDPATH**/ ?>