<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = config('herbguard.admin.email');
        $adminPassword = config('herbguard.admin.password');

        if ((bool) $adminEmail !== (bool) $adminPassword) {
            throw new \RuntimeException('Set both ADMIN_EMAIL and ADMIN_PASSWORD, or leave both unset.');
        }

        $this->call(PlantSeeder::class);

        if ($adminEmail && $adminPassword) {
            $this->call(AdminUserSeeder::class);
        } else {
            $this->command?->warn('Skipping admin user; run "php artisan db:seed --class=AdminUserSeeder" to create one interactively.');
        }
    }
}
