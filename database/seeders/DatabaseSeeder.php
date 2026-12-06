<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlantSeeder::class);

        if (app()->environment('production')) {
            $this->command?->warn('Skipping the demo admin seed in production. Provision a production admin separately.');

            return;
        }

        $this->call(AdminUserSeeder::class);
    }
}
