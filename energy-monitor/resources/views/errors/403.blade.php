@extends('layouts.app')

@section('title', 'Access Denied')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div class="text-center">
            <div class="mx-auto h-24 w-24 text-red-500">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 0h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
            </div>
            <h2 class="mt-6 text-3xl font-extrabold text-gray-900">
                Access Denied
            </h2>
            <p class="mt-2 text-sm text-gray-600">
                You don't have permission to access this resource.
            </p>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
            <div class="text-center">
                <h3 class="text-lg font-medium text-gray-900 mb-4">What happened?</h3>
                <p class="text-sm text-gray-600 mb-6">
                    You attempted to access a resource that requires higher privileges or is restricted to certain user roles.
                </p>
                
                <div class="space-y-4">
                    @auth
                    <div class="bg-blue-50 rounded-md p-4">
                        <h4 class="text-sm font-medium text-blue-900 mb-2">Current User</h4>
                        <p class="text-xs text-blue-800">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-blue-600">{{ auth()->user()->email }}</p>
                        <p class="text-xs text-blue-600 capitalize">Role: {{ auth()->user()->role }}</p>
                    </div>
                    @endauth
                    
                    <div class="bg-yellow-50 rounded-md p-4">
                        <h4 class="text-sm font-medium text-yellow-900 mb-2">What can you do?</h4>
                        <ul class="text-xs text-yellow-800 space-y-1 text-left">
                            @guest
                            <li>• Log in with an authorized account</li>
                            @endguest
                            @auth
                            <li>• Contact your administrator for access</li>
                            <li>• Check if you're using the correct account</li>
                            @endauth
                            <li>• Return to the dashboard</li>
                            <li>• Use the navigation menu to find accessible areas</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="flex flex-col sm:flex-row gap-3">
            @guest
            <a 
                href="{{ route('login') }}" 
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md text-center transition duration-150 ease-in-out"
            >
                Login
            </a>
            @endguest
            
            <button 
                onclick="window.history.back()" 
                class="flex-1 bg-gray-600 hover:bg-gray-700 text-white font-medium py-2 px-4 rounded-md transition duration-150 ease-in-out"
            >
                Go Back
            </button>
            
            @auth
            <a 
                href="{{ route('dashboard') }}" 
                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md text-center transition duration-150 ease-in-out"
            >
                Dashboard
            </a>
            @endauth
        </div>
        
        @auth
        <div class="bg-gray-50 rounded-md p-4">
            <h4 class="text-sm font-medium text-gray-900 mb-2">Available Areas</h4>
            <div class="grid grid-cols-1 gap-2 text-xs">
                <a href="{{ route('dashboard') }}" class="text-blue-600 hover:text-blue-500">Dashboard</a>
                @if(auth()->user()->role === 'admin')
                <a href="{{ route('filament.admin.resources.devices.index') }}" class="text-blue-600 hover:text-blue-500">Device Management</a>
                <a href="{{ route('filament.admin.resources.gateways.index') }}" class="text-blue-600 hover:text-blue-500">Gateway Management</a>
                <a href="{{ route('filament.admin.resources.users.index') }}" class="text-blue-600 hover:text-blue-500">User Management</a>
                @endif
            </div>
        </div>
        @endauth
        
        <div class="text-center">
            <p class="text-xs text-gray-500">
                Need access to this area? Contact your administrator at 
                <a href="mailto:admin@your-domain.com" class="text-blue-600 hover:text-blue-500">admin@your-domain.com</a>
            </p>
        </div>
    </div>
</div>
@endsection