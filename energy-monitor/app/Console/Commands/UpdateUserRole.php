<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class UpdateUserRole extends Command
{
    protected $signature = 'user:update-role {email} {role=admin}';
    protected $description = 'Update user role';

    public function handle()
    {
        $email = $this->argument('email');
        $role = $this->argument('role');
        
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            $this->error("User with email {$email} not found.");
            return 1;
        }
        
        $oldRole = $user->role;
        $user->role = $role;
        $user->save();
        
        $this->info("User {$email} role updated from '{$oldRole}' to '{$role}'");
        return 0;
    }
}