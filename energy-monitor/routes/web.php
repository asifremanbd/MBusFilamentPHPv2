<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Include temporary setup routes
// require __DIR__.'/temp.php'; // Disabled after initial setup for security

Route::get('/', function () {
    return redirect('/admin/login');
});

// Test route for debugging authentication
Route::get('/test-auth', function () {
    if (auth()->check()) {
        $user = auth()->user();
        return response()->json([
            'authenticated' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'isAdmin' => $user->isAdmin(),
                'canAccessPanel' => $user->canAccessPanel(\Filament\Facades\Filament::getPanel('admin'))
            ]
        ]);
    }
    return response()->json(['authenticated' => false]);
});

// Direct login route for testing
Route::get('/direct-login/{email}', function ($email) {
    $user = \App\Models\User::where('email', $email)->first();
    if ($user) {
        \Illuminate\Support\Facades\Auth::login($user);
        return redirect('/admin');
    }
    return 'User not found';
});

// Dashboard routes (protected by auth)
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route('dashboard.global');
    })->name('dashboard');
    
    Route::get('/dashboard/global', [App\Http\Controllers\DashboardController::class, 'globalDashboard'])
        ->name('dashboard.global');
    
    // Environment switcher routes
    Route::post('/admin/environment/switch', [App\Http\Controllers\EnvironmentController::class, 'switch'])
        ->name('admin.environment.switch');
    Route::get('/admin/environment/current', [App\Http\Controllers\EnvironmentController::class, 'getCurrentMode'])
        ->name('admin.environment.current');
    
    // Gateway dashboard route removed for simplified version
    
    // RTU Dashboard routes with proper middleware and authorization
    // Route::get('/dashboard/rtu/{gateway}', [App\Http\Controllers\RTUDashboardController::class, 'rtuDashboard'])
    //     ->name('dashboard.rtu')
    //     ->middleware(['auth', 'verified']);
});
