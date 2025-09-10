<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Energy Monitor')</title>

    <!-- DNS prefetch for external resources -->
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="dns-prefetch" href="//cdn.tailwindcss.com">

    <!-- Preconnect to critical resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Critical resource hints -->
    @if(app()->environment('production'))
        <!-- Preload critical CSS -->
        @vite(['resources/css/app.css'], 'build')
        <link rel="preload" as="style" href="{{ Vite::asset('resources/css/app.css') }}">
        
        <!-- Preload critical JavaScript -->
        @vite(['resources/js/app.js'], 'build')
        <link rel="preload" as="script" href="{{ Vite::asset('resources/js/app.js') }}">
    @else
        <!-- Development mode - use Vite dev server -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <!-- Optimized font loading -->
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"></noscript>

    <!-- Fallback for older browsers -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Performance optimizations -->
    <meta name="theme-color" content="#3b82f6">
    <meta name="color-scheme" content="light dark">
    
    <!-- Tailwind CSS CDN for error pages (only in development) -->
    @if(!app()->environment('production'))
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <!-- Additional meta tags for performance -->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="format-detection" content="telephone=no">
    <meta name="msapplication-tap-highlight" content="no">

    @stack('head')
</head>
<body class="font-sans antialiased bg-gray-50 dark:bg-gray-900">
    <!-- Loading indicator for better UX -->
    <div id="loading-indicator" class="fixed inset-0 bg-white dark:bg-gray-900 z-50 flex items-center justify-center" style="display: none;">
        <div class="loading"></div>
    </div>

    <div class="min-h-screen">
        @yield('content')
    </div>

    <!-- Deferred JavaScript loading -->
    @stack('scripts')
    
    <!-- Performance monitoring script -->
    <script>
        // Basic performance monitoring
        window.addEventListener('load', function() {
            // Hide loading indicator
            const loadingIndicator = document.getElementById('loading-indicator');
            if (loadingIndicator) {
                loadingIndicator.style.display = 'none';
            }
            
            // Log performance metrics (development only)
            @if(config('app.debug'))
            if (window.performance) {
                const perfData = window.performance.timing;
                const loadTime = perfData.loadEventEnd - perfData.navigationStart;
                console.log('Page load time:', loadTime + 'ms');
            }
            @endif
        });

        // Show loading indicator for navigation
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('a[href]:not([target="_blank"]):not([href^="#"]):not([href^="mailto:"]):not([href^="tel:"])');
            links.forEach(link => {
                link.addEventListener('click', function() {
                    const loadingIndicator = document.getElementById('loading-indicator');
                    if (loadingIndicator) {
                        loadingIndicator.style.display = 'flex';
                    }
                });
            });
        });
    </script>
</body>
</html>