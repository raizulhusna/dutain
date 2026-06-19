<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ReadOnlyAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'readonly.admin@panel.vipayz.com'],
            [
                'name' => 'Read Only Admin',
                'password' => 'ReadonlyAdmin123!',
                'is_admin' => true,
                'admin_access_mode' => 'read-only',
                'email_verified_at' => now(),
            ]
        );
    }
}