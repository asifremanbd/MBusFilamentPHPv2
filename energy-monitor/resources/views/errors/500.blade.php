@extends('layouts.app')

@section('title', 'Server Error')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <div class="mx-auto h-24 w-24 text-red-500">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                </svg>
            </div>
            <h2 class="mt-6 text-3xl font-extrabold text-gray-900">
                Server Error
            </h2>
            <p class="mt-2 text-sm text-gray-600">
                We're experiencing some technical difficulties. Our team has been notified and is working to resolve the issue.
            </p>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
            <div class="text-center">
                <h3 class="text-lg font-medium text-gray-900 mb-4">What happened?</h3>
                <p class="text-sm text-gray-600 mb-6">
                    An unexpected error occurred while processing your request. This issue has been automatically reported to our technical team.
                </p>
                
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-md p-4">
                        <h4 class="text-sm font-medium text-gray-900 mb-2">Error ID</h4>
                        <p class="text-xs font-mono text-gray-600">{{ Str::random(8) }}-{{ now()->format('YmdHis') }}</p>
                        <p class="text-xs text-gray-500 mt-1">Please reference this ID when contacting support</p>
                    </div>
                    
                    <div class="bg-blue-50 rounded-md p-4">
                        <h4 class="text-sm font-medium text-blue-900 mb-2">What can you do?</h4>
                        <ul class="text-xs text-blue-800 space-y-1 text-left">
                            <li>• Wait a few minutes and try again</li>
                            <li>• Check if the issue persists</li>
                            <li>• Contact support if the problem continues</li>
                        </ul>
                    </div>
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
                href="{{ route('dashboard') }}" 
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md text-center transition duration-150 ease-in-out"
            >
                Dashboard
            </a>
        </div>
        
        <div class="text-center">
            <p class="text-xs text-gray-500">
                If this problem persists, please contact our support team at 
                <a href="mailto:support@your-domain.com" class="text-blue-600 hover:text-blue-500">support@your-domain.com</a>
            </p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-refresh after 30 seconds
    setTimeout(function() {
        if (confirm('Would you like to try reloading the page?')) {
            window.location.reload();
        }
    }, 30000);
</script>
@endpush