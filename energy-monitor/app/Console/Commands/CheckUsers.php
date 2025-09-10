<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class CheckUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check users and their roles';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Users in database:');
        
        $users = User::all(['id', 'name', 'email', 'role']);
        
        if ($users->isEmpty()) {
            $this->warn('No users found in database.');
            return;
        }
        
        foreach ($users as $user) {
            $this->line("ID: {$user->id}, Name: {$user->name}, Email: {$user->email}, Role: {$user->role}");
        }
    }
}
