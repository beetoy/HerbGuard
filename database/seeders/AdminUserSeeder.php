<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('herbguard.admin.email');
        $password = config('herbguard.admin.password');

        if (! $email || ! $password) {
            throw new \RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD before seeding the admin user.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('herbguard.admin.name', 'Administrator'),
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );
    }
}
