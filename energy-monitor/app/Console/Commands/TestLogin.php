<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Filament\Facades\Filament;

class TestLogin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auth:test {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test user authentication and panel access';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            $this->error("User with email {$email} not found.");
            return;
        }
        
        $this->info("User found: {$user->name} ({$user->email})");
        $this->info("Role: {$user->role}");
        $this->info("Is Admin: " . ($user->isAdmin() ? 'Yes' : 'No'));
        $this->info("Is Operator: " . ($user->isOperator() ? 'Yes' : 'No'));
        
        // Test panel access
        $panel = Filament::getPanel('admin');
        $canAccess = $user->canAccessPanel($panel);
        $this->info("Can Access Panel: " . ($canAccess ? 'Yes' : 'No'));
        
        // Test authentication
        Auth::login($user);
        $this->info("Authentication test: " . (Auth::check() ? 'Success' : 'Failed'));
        $this->info("Authenticated user: " . (Auth::user() ? Auth::user()->email : 'None'));
    }
}
