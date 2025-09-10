<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create {--email=admin@example.com} {--password=password}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an admin user or check existing admin users';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->option('email');
        $password = $this->option('password');
        
        // Check for existing admin users
        $adminUsers = User::where('role', 'admin')->get();
        
        if ($adminUsers->count() > 0) {
            $this->info('Existing admin users:');
            foreach ($adminUsers as $admin) {
                $this->line("- {$admin->name} ({$admin->email})");
            }
        } else {
            $this->info('No admin users found.');
        }
        
        // Check if the specified email already exists
        $existingUser = User::where('email', $email)->first();
        
        if ($existingUser) {
            if ($existingUser->role === 'admin') {
                $this->info("Admin user with email {$email} already exists.");
            } else {
                $this->info("User with email {$email} exists but is not an admin (role: {$existingUser->role}).");
            }
            return;
        }
        
        // Create new admin user
        $admin = User::create([
            'name' => 'Admin User',
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);
        
        $this->info("Admin user created successfully!");
        $this->line("Email: {$email}");
        $this->line("Password: {$password}");
        $this->warn("Please change the password after first login.");
    }
}
