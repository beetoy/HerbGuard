<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('The demo admin CSV must not be used in production.');
        }

        [$name, $email, $password] = $this->readDemoAdmin();

        if (! is_string($name) || trim($name) === '') {
            throw new \RuntimeException('An admin name is required.');
        }

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('A valid admin email address is required.');
        }

        if (! is_string($password) || $password === '') {
            throw new \RuntimeException('An admin password is required.');
        }

        User::updateOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => trim($name),
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );
    }

    private function readDemoAdmin(): array
    {
        $path = database_path('data/admin.csv');

        if (! is_readable($path)) {
            throw new \RuntimeException("Demo admin CSV is missing or unreadable: {$path}");
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            throw new \RuntimeException("Unable to read demo admin CSV: {$path}");
        }

        $rows = array_map('str_getcsv', $lines);

        if (count($rows) !== 2 || $rows[0] !== ['name', 'email', 'password'] || count($rows[1]) !== 3) {
            throw new \RuntimeException('Demo admin CSV must contain a header and exactly one name,email,password row.');
        }

        return $rows[1];
    }
}
