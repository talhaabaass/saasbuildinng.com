<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /** Creates (or resets) the admin-panel login from ADMIN_* values in .env. */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@backylinks.test')],
            [
                'name' => env('ADMIN_NAME', 'Admin'),
                'password' => env('ADMIN_PASSWORD', 'Admin@12345'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );
    }
}
