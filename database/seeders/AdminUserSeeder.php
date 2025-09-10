<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminEmail = env('ADMIN_EMAIL');
        $adminPassword = env('ADMIN_PASSWORD');
        
        if (!$adminEmail || !$adminPassword) {
            $this->command->error('ADMIN_EMAIL and ADMIN_PASSWORD environment variables are required for admin user creation.');
            $this->command->info('Please set these in your .env file:');
            $this->command->info('ADMIN_EMAIL=your-admin@domain.com');
            $this->command->info('ADMIN_PASSWORD=your-secure-password');
            return;
        }
        
        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Admin User',
                'email' => $adminEmail,
                'password' => Hash::make($adminPassword),
                'email_verified_at' => now(),
            ]
        );
        
        $this->command->info("Admin user created with email: {$adminEmail}");
    }
}
