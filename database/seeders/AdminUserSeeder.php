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
        $name = config('herbguard.admin.name', 'Administrator');
        $password = config('herbguard.admin.password');
        $interactive = ! $email || ! $password;

        if ($interactive && ! $this->command) {
            throw new \RuntimeException(
                'Set ADMIN_EMAIL and ADMIN_PASSWORD or run this seeder through Artisan to enter them interactively.'
            );
        }

        if (! $email) {
            $email = trim((string) $this->command->ask('Admin email'));
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('A valid admin email address is required.');
        }

        if ($interactive) {
            $name = trim((string) $this->command->ask('Admin name', $name ?: 'Administrator'));
        } elseif (! $name) {
            $name = 'Administrator';
        }

        if (! $name) {
            throw new \RuntimeException('An admin name is required.');
        }

        if (! $password) {
            $password = $this->command->secret('Admin password (at least 12 characters)');
            $confirmation = $this->command->secret('Confirm admin password');

            if (! is_string($password) || ! hash_equals($password, (string) $confirmation)) {
                throw new \RuntimeException('The admin passwords do not match.');
            }
        }

        if (strlen($password) < 12) {
            throw new \RuntimeException('The admin password must be at least 12 characters.');
        }

        User::updateOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );
    }
}
